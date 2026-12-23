<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\PersonalData;

use App\Application\PersonalData\Contracts\PersonalDataSourceInterface;
use App\Domain\PersonalData\ValueObjects\PersonalDataSubject;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use DateTimeImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Domain\Repositories\MentorDecisionRepositoryInterface;
use Modules\Achievements\Domain\ValueObjects\MentorDecision;
use Modules\Achievements\Infrastructure\Community\LedgerCommunityMetrics;
use Modules\Achievements\Infrastructure\PersonalData\ActivityPersonalDataSource;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Modules\Achievements\Tests\Support\BuildsActivityFacts;
use Tests\Support\PersonalData\PersonalDataPerson;
use Tests\Support\PersonalData\PersonalDataSourceTestCase;

final class ActivityPersonalDataSourceTest extends PersonalDataSourceTestCase
{
    use BuildsAchievements;
    use BuildsActivityFacts;

    protected ?string $moduleName = 'achievements';

    protected function personalDataSource(): PersonalDataSourceInterface
    {
        return $this->app->make(ActivityPersonalDataSource::class);
    }

    protected function seedPersonalData(PersonalDataSubject $subject, PersonalDataPerson $person): void
    {
        $userId = (string) $subject->userId();
        [$newcomer, $veteran] = [$this->account(), $this->account()];
        $this->ledgerSubject('game-tables.session', 'mesa-'.$userId, 'game_session', [
            $this->recordedFact($userId, 'director', system: 'dnd'),
            $this->recordedFact($newcomer),
        ]);
        $this->decided($newcomer, $userId);
        $this->decided($userId, $veteran);
    }

    protected function personalDataTables(): array
    {
        return ['achievements_facts', 'achievements_mentor_decisions'];
    }

    public function test_the_copy_tells_what_was_done_in_words(): void
    {
        $ana = $this->account();
        $this->ledgerSubject('tournaments.tournament', 't1', 'tournament', [$this->recordedFact($ana, 'player', '2026-03-14 18:00:00', 'chess', 2)]);
        $this->ledgerSubject('newer.thing', 'x1', 'something_new', [$this->recordedFact($ana, 'some_role', '2026-03-15 18:00:00')]);

        $export = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($ana));

        $this->assertSame(['tournament', 'player', 2, ['game_system' => 'Chess']], [
            $export->data['activities'][0]['kind'], $export->data['activities'][0]['role'],
            $export->data['activities'][0]['placement'], $export->data['activities'][0]['details'],
        ]);
        $this->assertSame('Torneo', $export->records[0]->title);
        $this->assertSame(['Jugador', 'Chess', '2'], array_slice(array_values($export->records[0]->fields), 1));
        // What this release does not know never shows its technical key
        $this->assertSame('Otra actividad', $export->records[1]->title);
        $this->assertSame('Otro papel', $export->records[1]->fields['Papel']);
    }

    public function test_nobody_learns_from_their_copy_who_was_new_nor_when_they_first_played(): void
    {
        [$mentor, $newcomer, $other] = [$this->account(), $this->account(), $this->account()];
        $this->decided($newcomer, $mentor, '2026-04-11 19:37:00');
        $this->decided($other, $mentor, '2026-05-02 10:12:00');

        $export = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($mentor));

        $this->assertSame(2, $export->data['people_welcomed']);
        $this->assertSame(['Personas a las que has dado la bienvenida' => '2'], $export->records[0]->fields);
        $everything = (string) json_encode([$export->data, $export->records]);
        foreach ([$newcomer, $other, '2026-04', '2026-05', '04/2026', '05/2026', '19:37', '10:12'] as $hint) {
            $this->assertStringNotContainsString($hint, $everything);
        }
    }

    public function test_whoever_was_new_is_told_so_and_never_by_whom(): void
    {
        [$mentor, $newcomer] = [$this->account(), $this->account()];
        $this->decided($newcomer, $mentor);

        $export = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($newcomer));

        $this->assertTrue($export->data['first_game_reviewed']);
        $this->assertSame(0, $export->data['people_welcomed']);
        $this->assertStringNotContainsString($mentor, (string) json_encode([$export->data, $export->records]));
    }

    public function test_erasing_a_mentor_leaves_the_newcomer_decided_and_moves_no_date(): void
    {
        [$mentor, $newcomer] = [$this->account(), $this->account()];
        $this->decided($newcomer, $mentor);
        $before = DB::table('achievements_mentor_decisions')->first(['decided_at', 'created_at', 'updated_at']);

        $this->erase($mentor);

        $row = DB::table('achievements_mentor_decisions')->sole();
        $this->assertSame($newcomer, $row->newcomer_id);
        $this->assertNull($row->mentor_id);
        $this->assertEquals($before, DB::table('achievements_mentor_decisions')->first(['decided_at', 'created_at', 'updated_at']));
    }

    public function test_cached_progress_goes_only_once_the_erasure_stands(): void
    {
        [$ana, $luis] = [$this->account(), $this->account()];
        $this->ledgerSubject('game-tables.session', 's1', 'game_session', [$this->recordedFact($ana), $this->recordedFact($luis)]);
        Cache::put(LedgerCommunityMetrics::CACHE_PREFIX.$luis, ['people' => 1], 300);

        DB::beginTransaction();
        $this->personalDataSource()->eraseFor(PersonalDataSubject::forAccount($ana));
        DB::rollBack();
        $this->assertTrue(Cache::has(LedgerCommunityMetrics::CACHE_PREFIX.$luis));

        $this->erase($ana);
        $this->assertFalse(Cache::has(LedgerCommunityMetrics::CACHE_PREFIX.$luis));
    }

    public function test_a_deactivated_account_keeps_what_it_did(): void
    {
        $ana = $this->account();
        $this->ledgerSubject('game-tables.session', 's1', 'game_session', [$this->recordedFact($ana)]);

        UserModel::query()->findOrFail($ana)->delete();

        $this->assertSame(1, DB::table('achievements_facts')->where('user_id', $ana)->count());
    }

    /**
     * A table or a column nobody thought of fails here. The settings hold switches, numbers and the
     * names of the levels, and the only files are badge images.
     */
    public function test_every_table_and_column_of_the_module_is_accounted_for(): void
    {
        $covered = [
            // achievements.activity
            'achievements_facts' => ['id', 'source_type', 'subject_id', 'user_id', 'role', 'kind', 'occurred_at', 'attributes', 'placement', 'created_at', 'updated_at'],
            'achievements_mentor_decisions' => ['newcomer_id', 'mentor_id', 'decided_at', 'created_at', 'updated_at'],
            // achievements.challenges
            'achievements_challenge_contributors' => ['challenge_id', 'user_id', 'contribution', 'last_contribution_at', 'created_at', 'updated_at'],
            'achievements_challenge_audience' => ['challenge_id', 'user_id', 'is_member', 'created_at', 'updated_at'],
            'achievements_challenge_listed' => ['challenge_id', 'user_id', 'listed_at'],
            // closed_by and created_by. The rest is the challenge itself and totals of everybody
            'achievements_challenges' => [
                'id', 'name', 'description', 'rule', 'audience', 'starts_on', 'ends_on', 'reward_achievement_id', 'count_version',
                'progress', 'contributors', 'progress_at', 'completed_at', 'shown_progress', 'shown_contributors', 'shown_completed_at',
                'shown_at', 'closed_at', 'closed_by', 'created_by', 'created_at', 'updated_at',
            ],
            // achievements.grants
            'achievements_grants' => ['id', 'user_id', 'achievement_id', 'season', 'season_key', 'granted_at', 'source', 'actor_id', 'silent', 'created_at', 'updated_at'],
            'achievements_grant_log' => ['id', 'achievement_id', 'achievement_name', 'user_id', 'actor_id', 'action', 'source', 'season_key', 'reason', 'created_at'],
            'achievements_pending_notices' => ['grant_id', 'kind', 'user_id', 'granted_at'],
            // achievements.preferences
            'achievements_preferences' => ['user_id', 'hidden', 'featured', 'announce_rare', 'in_leaderboard', 'created_at', 'updated_at'],
            // achievements.recognitions
            'achievements_recognitions' => ['id', 'type_id', 'giver_id', 'receiver_id', 'source_type', 'subject_id', 'kind', 'given_at', 'created_at', 'updated_at'],
            'achievements_recognition_prompts' => ['user_id', 'source_type', 'subject_id', 'prompted_at'],
            // Written by the site about achievements, never about anybody
            'achievements_catalogue' => ['id', 'name', 'description', 'icon', 'colour', 'image_public_id', 'points', 'is_secret', 'is_active', 'rule', 'starter_key', 'created_at', 'updated_at'],
            'achievements_recognition_types' => ['id', 'name', 'icon', 'colour', 'is_active', 'starter_key', 'audience', 'created_at', 'updated_at'],
            'achievements_starter_keys' => ['starter_key', 'created_at'],
            // Which activity is being refreshed. For the core's sources about accounts (core.account,
            // core.profile-completed) the subject is the account's id, which leads to nobody once it is
            // anonymized: kept on purpose, since whoever refreshes an activity takes this row before the
            // accounts and an erasure taking it after would wait in a circle
            'achievements_subject_locks' => ['source_type', 'subject_id'],
            // When each source was read whole
            'achievements_recalculations' => ['source_type', 'completed_at', 'created_at', 'updated_at'],
            // The nightly photo: how many people are active and the share holding each achievement
            'achievements_snapshots' => ['key', 'taken_at', 'data', 'created_at', 'updated_at'],
        ];

        $tables = array_values(array_filter(
            array_map(static fn (array $table): string => $table['name'], DB::getSchemaBuilder()->getTables()),
            static fn (string $table): bool => str_starts_with($table, 'achievements_'),
        ));

        $this->assertEqualsCanonicalizing(array_keys($covered), $tables, 'A new table needs a source or a reason why it holds nothing about a person.');

        foreach ($covered as $table => $columns) {
            $this->assertEqualsCanonicalizing($columns, DB::getSchemaBuilder()->getColumnListing($table), "A new column of {$table} needs a source or a reason why it holds nothing about a person.");
        }
    }

    private function decided(string $newcomer, string $mentor, string $at = '2026-03-28 18:00:00'): void
    {
        $this->app->make(MentorDecisionRepositoryInterface::class)->record([new MentorDecision($newcomer, $mentor, new DateTimeImmutable($at))]);
    }

    private function erase(string $userId): void
    {
        DB::transaction(fn () => $this->personalDataSource()->eraseFor(PersonalDataSubject::forAccount($userId)));
    }
}
