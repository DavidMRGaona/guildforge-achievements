<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Integration\Search;

use App\Application\Search\Services\SearchSourceRegistryInterface;
use App\Infrastructure\Search\Persistence\Eloquent\Models\SearchDocumentModel;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Application\DTOs\AchievementsSettings;
use Modules\Achievements\Application\Services\AchievementsSettingsInterface;
use Modules\Achievements\Infrastructure\Search\AchievementSearchSource;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Tests\Support\Modules\ModuleTestCase;

/**
 * Achievements in the site search: what the catalogue shows to anybody (active, obtainable, not
 * secret), never a secret by its real name, kept up to date on save. The test queue is "sync", so
 * the after-commit refresh runs inside the test.
 */
final class AchievementSearchSourceTest extends ModuleTestCase
{
    use BuildsAchievements;

    protected ?string $moduleName = 'achievements';

    protected bool $autoEnableModule = true;

    private AchievementSearchSource $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutStarterCatalogue();
        $this->source = $this->app->make(AchievementSearchSource::class);
    }

    public function test_the_registry_offers_achievements_with_their_labels(): void
    {
        $found = null;
        foreach ($this->app->make(SearchSourceRegistryInterface::class)->indexedSources() as $candidate) {
            if ($candidate->type() === 'achievements.achievements') {
                $found = $candidate;
            }
        }

        $this->assertInstanceOf(AchievementSearchSource::class, $found);
        $this->assertSame('Logros', $found->label());
        $this->assertSame('Logro', $found->itemLabel());
        $this->assertNull($found->pastLabel());
    }

    public function test_an_active_achievement_has_a_document_linking_to_its_place_in_the_catalogue(): void
    {
        $achievement = $this->achievement(['version' => 1, 'metric' => 'manual'], [
            'name' => 'Maestro de campaña',
            'description' => 'Dirige una campaña entera',
        ]);

        $document = $this->source->document($achievement->id);

        $this->assertNotNull($document);
        $this->assertSame('Maestro de campaña', $document->title);
        $this->assertSame('Dirige una campaña entera', $document->body);
        $this->assertSame('/logros#logro-'.$achievement->id, $document->url);
        $this->assertSame([$achievement->id], $this->documentIds());
    }

    public function test_a_secret_achievement_is_never_indexed_nor_found_by_its_real_name(): void
    {
        $secret = $this->achievement(['version' => 1, 'metric' => 'manual'], [
            'name' => 'Dragón dormido',
            'description' => 'Despierta al dragón',
            'is_secret' => true,
        ]);

        $this->assertNull($this->source->document($secret->id));
        $this->assertSame([], $this->documentIds());
        $this->assertSame(0, SearchDocumentModel::query()->where('title', 'like', '%Drag%')->orWhere('body', 'like', '%drag%')->count());
    }

    public function test_switched_off_unreadable_and_sourceless_achievements_have_no_document(): void
    {
        $off = $this->achievement(['version' => 1, 'metric' => 'manual'], ['is_active' => false]);
        $broken = $this->achievement('{"version":99}');
        $withoutSource = $this->achievement($this->countRule('kind_nobody_offers'));

        foreach ([$off, $broken, $withoutSource] as $achievement) {
            $this->assertNull($this->source->document($achievement->id));
        }
        $this->assertSame([], $this->documentIds());
    }

    public function test_malformed_ids_have_no_document(): void
    {
        $this->assertNull($this->source->document('not-a-uuid'));
        $this->assertSame([], $this->source->visibleSearchHits(['not-a-uuid'], null));
    }

    public function test_the_index_follows_the_catalogue_when_an_achievement_changes(): void
    {
        $achievement = $this->achievement(['version' => 1, 'metric' => 'manual'], ['name' => 'Primera sangre']);
        $this->assertSame('Primera sangre', $this->storedTitle($achievement->id));

        $achievement->update(['name' => 'Segunda sangre']);
        $this->assertSame('Segunda sangre', $this->storedTitle($achievement->id));

        // Made secret: the stored row, and so its real name, leaves the index
        $achievement->update(['is_secret' => true]);
        $this->assertNull($this->storedTitle($achievement->id));

        $achievement->update(['is_secret' => false, 'is_active' => false]);
        $this->assertNull($this->storedTitle($achievement->id));

        $achievement->update(['is_active' => true]);
        $this->assertSame('Segunda sangre', $this->storedTitle($achievement->id));

        $achievement->delete();
        $this->assertNull($this->storedTitle($achievement->id));
    }

    public function test_the_check_when_reading_drops_what_stopped_being_visible_before_the_refresh(): void
    {
        $shown = $this->achievement(['version' => 1, 'metric' => 'manual']);
        $hidden = $this->achievement(['version' => 1, 'metric' => 'manual']);
        $secret = $this->achievement(['version' => 1, 'metric' => 'manual'], ['is_secret' => true]);

        $this->assertSame([$shown->id, $hidden->id], $this->sorted($this->source->visibleSearchHits([$shown->id, $hidden->id, $secret->id], null)));

        // Written without events: the stored documents still hold the old rows
        DB::table('achievements_catalogue')->where('id', $hidden->id)->update(['is_active' => false]);

        $this->assertSame([$shown->id], $this->source->visibleSearchHits([$shown->id, $hidden->id, $secret->id], null));
    }

    public function test_changing_the_settings_refreshes_the_documents(): void
    {
        $settings = $this->app->make(AchievementsSettingsInterface::class);
        $achievement = $this->achievement(['version' => 1, 'metric' => 'manual', 'window' => ['type' => 'season']]);
        $this->assertNotNull($this->storedTitle($achievement->id));

        $current = $settings->settings();
        $settings->save(AchievementsSettings::fromArray(['seasons_and_streaks' => false] + $current->toArray()));
        $this->assertNull($this->storedTitle($achievement->id));

        $settings->save(AchievementsSettings::fromArray(['seasons_and_streaks' => true] + $current->toArray()));
        $this->assertNotNull($this->storedTitle($achievement->id));
    }

    /**
     * @return list<string>
     */
    private function documentIds(): array
    {
        $ids = [];
        foreach ($this->source->documents() as $document) {
            $ids[] = $document->id;
        }

        return $ids;
    }

    private function storedTitle(string $id): ?string
    {
        $title = SearchDocumentModel::query()->where('type', AchievementSearchSource::TYPE)->where('source_id', $id)->value('title');

        return is_string($title) ? $title : null;
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    private function sorted(array $ids): array
    {
        sort($ids);

        return $ids;
    }
}
