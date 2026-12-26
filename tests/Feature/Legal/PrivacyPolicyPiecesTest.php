<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\Legal;

use App\Application\Legal\Services\PrivacyPolicyAssemblerInterface;
use App\Domain\PersonalData\ValueObjects\PersonalDataSubject;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Application\Services\AchievementGranterInterface;
use Modules\Achievements\Domain\Enums\GrantSource;
use Modules\Achievements\Domain\ValueObjects\NewGrant;
use Modules\Achievements\Infrastructure\PersonalData\GrantsPersonalDataSource;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Tests\Support\Legal\PrivacyPolicyPiecesTestCase;

/**
 * What the privacy policy says of the achievements (achievements#95), against what the module does.
 */
final class PrivacyPolicyPiecesTest extends PrivacyPolicyPiecesTestCase
{
    use BuildsAchievements;

    protected ?string $moduleName = 'achievements';

    public function test_the_policy_is_written_with_the_text_of_the_module(): void
    {
        $policy = $this->app->make(PrivacyPolicyAssemblerInterface::class)->assemble();

        $this->assertContains('achievements', $policy->ownTextModules);
        $this->assertNotContains('achievements', $policy->reserveModules);
        $this->assertNotContains('achievements', array_map(static fn ($gap): string => $gap->module, $policy->gaps));

        foreach (['<h3>Logros</h3>', '<strong>Registro de logros:</strong>', 'los retos de los logros'] as $said) {
            $this->assertStringContainsString($said, $policy->html);
        }
    }

    /**
     * «Del historial queda solo qué logro se concedió o se retiró y cuándo, sin su nombre ni el motivo», and
     * what the team did stays
     */
    public function test_only_what_the_policy_says_is_left_in_the_history(): void
    {
        $said = $this->policyPieces()->uses[0]->retention;
        $this->assertStringContainsString('Del historial queda solo qué logro se concedió o se retiró y cuándo, sin su nombre ni el motivo.', $said);
        $this->assertStringContainsString('Lo que hizo como parte del equipo se queda, sin su nombre.', $said);

        $person = $this->account();
        $team = $this->account();
        $granter = $this->app->make(AchievementGranterInterface::class);
        $achievement = $this->achievement(['version' => 1, 'metric' => 'manual'], ['name' => 'Gran ayuda']);
        $granter->grant(new NewGrant($person, $achievement->id, GrantSource::Manual, silent: true, actorId: $team, reason: 'Ayudó a Ana'));
        $source = $this->app->make(GrantsPersonalDataSource::class);

        $source->eraseFor(PersonalDataSubject::forAccount($person));

        $this->assertDatabaseCount('achievements_grants', 0);
        $left = DB::table('achievements_grant_log')->sole();
        $this->assertSame([null, null, 'Gran ayuda', 'granted'], [$left->user_id, $left->reason, $left->achievement_name, $left->action]);
        $this->assertNotNull($left->created_at);

        $source->eraseFor(PersonalDataSubject::forAccount($team));
        $this->assertDatabaseCount('achievements_grant_log', 1);
    }

    /**
     * «hace falta su consentimiento, que viene desactivado», and leaving the leaderboard is a choice
     */
    public function test_announcing_is_off_until_the_person_turns_it_on_as_the_policy_says(): void
    {
        $this->assertStringContainsString('hace falta su consentimiento (art. 6.1.a), que viene desactivado.', $this->policyPieces()->uses[0]->legalBasis);

        $person = $this->account();
        DB::table('achievements_preferences')->insert(['user_id' => $person]);
        $preferences = DB::table('achievements_preferences')->sole();

        $this->assertFalse((bool) $preferences->announce_rare);
        $this->assertTrue((bool) $preferences->in_leaderboard);
    }
}
