<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\Search;

use App\Application\Search\Contracts\ChecksSearchHits;
use App\Application\Search\Contracts\IndexedSearchSourceInterface;
use App\Application\Search\DTOs\SearchDocumentDTO;
use Illuminate\Support\Str;
use Modules\Achievements\Application\DTOs\AchievementViewDTO;
use Modules\Achievements\Application\Services\AchievementShowcaseInterface;

/**
 * The achievements the catalogue shows to anybody: what `/logros` draws for a guest, which is the
 * one rule (active, obtainable now, features following the modules and switches in force). A secret
 * achievement is masked in that view, so it is never indexed: it cannot be found by its real name,
 * nor by the generic text every secret shares. Nothing here depends on who searches, so a document
 * is the same for everybody and the result opens the catalogue at its card.
 */
final class AchievementSearchSource implements ChecksSearchHits, IndexedSearchSourceInterface
{
    public const string TYPE = 'achievements.achievements';

    /** The id of the catalogue's card of an achievement (the page names it the same way) */
    public const string ANCHOR_PREFIX = 'logro-';

    public function type(): string
    {
        return self::TYPE;
    }

    public function label(): string
    {
        return __('achievements::messages.search.label');
    }

    public function itemLabel(): string
    {
        return __('achievements::messages.search.item');
    }

    public function pastLabel(): ?string
    {
        return null;
    }

    public function document(string $id): ?SearchDocumentDTO
    {
        // Keys are uuids: anything else matches no row
        if (! Str::isUuid($id)) {
            return null;
        }

        $view = $this->shown()[strtolower($id)] ?? null;

        return $view instanceof AchievementViewDTO ? $this->toDocument($view) : null;
    }

    /**
     * @return iterable<SearchDocumentDTO>
     */
    public function documents(): iterable
    {
        foreach ($this->shown() as $view) {
            yield $this->toDocument($view);
        }
    }

    public function visibleSearchHits(array $ids, ?object $user): array
    {
        $shown = $this->shown();

        return array_values(array_filter(
            $ids,
            static fn (string $id): bool => Str::isUuid($id) && isset($shown[strtolower($id)]),
        ));
    }

    /**
     * What a guest sees in the catalogue, without the masked ones, by lower-case id. The showcase is
     * bound "scoped" (it remembers the catalogue and the settings it read): a fresh one per call, so
     * a worker or a long request never answers from what it read before.
     *
     * @return array<string, AchievementViewDTO>
     */
    private function shown(): array
    {
        app()->forgetInstance(AchievementShowcaseInterface::class);

        $shown = [];

        foreach (resolve(AchievementShowcaseInterface::class)->catalogueFor(null) as $view) {
            if (! $view->masked && ! $view->secret) {
                $shown[strtolower($view->id)] = $view;
            }
        }

        return $shown;
    }

    private function toDocument(AchievementViewDTO $view): SearchDocumentDTO
    {
        return new SearchDocumentDTO(
            id: $view->id,
            title: $view->name,
            body: trim($view->description),
            url: route('achievements.index', [], false).'#'.self::ANCHOR_PREFIX.strtolower($view->id),
            imagePublicId: $view->imagePublicId,
        );
    }
}
