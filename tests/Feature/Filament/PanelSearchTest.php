<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\Filament;

use Filament\GlobalSearch\GlobalSearchResult;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Modules\Achievements\Application\DTOs\AchievementsSettings;
use Modules\Achievements\Application\Services\AchievementsSettingsInterface;
use Modules\Achievements\Filament\Resources\AchievementResource;
use Modules\Achievements\Filament\Resources\ChallengeResource;
use Modules\Achievements\Filament\Resources\RecognitionTypeResource;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Models\RecognitionTypeModel;
use Modules\Achievements\Policies\AchievementPolicy;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Modules\Achievements\Tests\Support\BuildsChallenges;
use Tests\Support\Filament\AdminPanel;
use Tests\Support\Filament\AssertsGlobalSearchConvention;
use Tests\Support\Modules\ModuleTestCase;

/**
 * The panel search (Cmd/Ctrl+K) finds achievements, challenges and recognition types by name
 * (achievements#68). The team sees secret achievements by name; whoever may only view the
 * catalogue never finds one, nor reads its name.
 */
final class PanelSearchTest extends ModuleTestCase
{
    use AssertsGlobalSearchConvention;
    use BuildsAchievements;
    use BuildsChallenges;

    protected ?string $moduleName = 'achievements';

    protected bool $autoEnableModule = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutStarterCatalogue();
        $this->app->make(AchievementsSettingsInterface::class)->save(new AchievementsSettings(recognitions: true, challenges: true));
        $this->app->forgetScopedInstances();
        $this->registerOnAdminPanel(resources: [AchievementResource::class, ChallengeResource::class, RecognitionTypeResource::class]);
        $this->actingAs($this->userWith(AchievementPolicy::MANAGE));
    }

    public function test_every_resource_says_how_the_panel_search_finds_it(): void
    {
        $this->assertPanelResourcesDeclareGlobalSearch('Modules\\Achievements\\');
    }

    public function test_an_achievement_is_found_by_its_name_and_a_secret_one_too_for_the_team(): void
    {
        $this->achievement($this->countRule(), ['name' => 'Gran estratega']);
        $secret = $this->achievement($this->countRule(), ['name' => 'Estratega oculto', 'is_secret' => true]);

        $titles = $this->titles($this->search('estratega'), AchievementResource::class);

        $this->assertEqualsCanonicalizing(['Gran estratega', 'Estratega oculto'], $titles);
        $this->assertSame(
            AchievementResource::getUrl('edit', ['record' => $secret]),
            $this->group($this->search('oculto'), AchievementResource::class)[0]->url,
        );
    }

    public function test_whoever_may_only_view_opens_the_view_page_and_never_finds_a_secret(): void
    {
        $visible = $this->achievement($this->countRule(), ['name' => 'Gran estratega']);
        $this->achievement($this->countRule(), ['name' => 'Estratega oculto', 'is_secret' => true]);
        $this->actingAs($this->userWith(AchievementPolicy::VIEW_ANY));

        $results = $this->group($this->search('estratega'), AchievementResource::class);

        $this->assertCount(1, $results);
        $this->assertSame('Gran estratega', $this->title($results[0]));
        $this->assertSame(AchievementResource::getUrl('view', ['record' => $visible]), $results[0]->url);
        $this->assertSame([], $this->group($this->search('oculto'), AchievementResource::class));
    }

    public function test_a_secret_name_is_masked_in_the_record_title_for_whoever_may_only_view(): void
    {
        $secret = $this->achievement($this->countRule(), ['name' => 'Estratega oculto', 'is_secret' => true]);

        $this->assertSame('Estratega oculto', AchievementResource::getRecordTitle($secret));

        $this->actingAs($this->userWith(AchievementPolicy::VIEW_ANY));

        $this->assertSame((string) __('achievements::messages.secret.name'), AchievementResource::getRecordTitle($secret));
    }

    public function test_a_challenge_is_found_by_its_name_and_a_viewer_gets_the_list_by_that_name(): void
    {
        $this->challenge(attributes: ['name' => 'Cien partidas']);

        $this->assertSame(['Cien partidas'], $this->titles($this->search('partidas'), ChallengeResource::class));

        $this->actingAs($this->userWith(AchievementPolicy::VIEW_ANY));
        $result = $this->group($this->search('partidas'), ChallengeResource::class)[0];

        $this->assertSame(ChallengeResource::getUrl('index', ['search' => 'Cien partidas']), $result->url);
    }

    public function test_challenges_and_recognition_types_are_not_found_with_their_switch_off(): void
    {
        $this->challenge(attributes: ['name' => 'Cien partidas']);
        RecognitionTypeModel::query()->create(['name' => 'Gran estrategia', 'icon' => 'target', 'colour' => 'teal', 'is_active' => true, 'audience' => 'both']);
        $this->app->make(AchievementsSettingsInterface::class)->save(new AchievementsSettings(recognitions: false, challenges: false));
        $this->app->forgetScopedInstances();

        $this->assertSame([], $this->search('partidas'));
        $this->assertSame([], $this->search('estrategia'));
    }

    public function test_a_recognition_type_is_found_by_its_name(): void
    {
        $type = RecognitionTypeModel::query()->create(['name' => 'Gran estrategia', 'icon' => 'target', 'colour' => 'teal', 'is_active' => true, 'audience' => 'both']);

        $result = $this->group($this->search('estrategia'), RecognitionTypeResource::class)[0];

        $this->assertSame('Gran estrategia', $this->title($result));
        $this->assertSame(RecognitionTypeResource::getUrl('edit', ['record' => $type]), $result->url);
    }

    public function test_nobody_without_the_permissions_finds_anything(): void
    {
        $this->achievement($this->countRule(), ['name' => 'Gran estratega']);
        $this->challenge(attributes: ['name' => 'Cien partidas']);
        $this->actingAs($this->userWith('events.view_any'));

        $this->assertSame([], $this->search('estratega'));
        $this->assertSame([], $this->search('partidas'));
    }

    /**
     * @return array<string, list<GlobalSearchResult>>
     */
    private function search(string $query): array
    {
        $provider = AdminPanel::get()->getGlobalSearchProvider();
        $this->assertNotNull($provider);
        $results = $provider->getResults($query);
        $this->assertNotNull($results);

        $groups = [];

        foreach ($results->getCategories() as $group => $groupResults) {
            $groups[(string) $group] = array_values(array_filter(
                $groupResults instanceof Collection ? $groupResults->all() : (array) $groupResults,
                static fn (mixed $result): bool => $result instanceof GlobalSearchResult,
            ));
        }

        return $groups;
    }

    /**
     * @param  array<string, list<GlobalSearchResult>>  $results
     * @param  class-string<AchievementResource|ChallengeResource|RecognitionTypeResource>  $resource
     * @return list<GlobalSearchResult>
     */
    private function group(array $results, string $resource): array
    {
        return $results[mb_ucfirst($resource::getPluralModelLabel())] ?? [];
    }

    /**
     * @param  array<string, list<GlobalSearchResult>>  $results
     * @param  class-string<AchievementResource|ChallengeResource|RecognitionTypeResource>  $resource
     * @return list<string>
     */
    private function titles(array $results, string $resource): array
    {
        return array_map($this->title(...), $this->group($results, $resource));
    }

    private function title(GlobalSearchResult $result): string
    {
        return $result->title instanceof Htmlable ? $result->title->toHtml() : $result->title;
    }
}
