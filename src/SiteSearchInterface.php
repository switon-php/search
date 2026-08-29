<?php

declare(strict_types=1);

namespace Switon\Search;

use Switon\Core\Attribute\AiEntry;

/**
 * Search one configured site and map its response to hits.
 *
 * @see \Switon\Search\SitesInterface::get() Resolve a site by ID
 * @see \Switon\Search\SiteExtractorInterface::extract() Map response rows
 *
 * @see \Switon\Search\SiteSearch
 */
#[AiEntry('site-search', 'site-query')]
interface SiteSearchInterface
{
    /**
     * Mapped hits need both a title and a URL. Without an item mapping, JSON rows
     * retain nested values and HTML rows contain the selected element's text.
     * A non-200 response carries an empty results list, status and optional engine.
     *
     * @param callable(): bool $shouldAbort Return true to cancel the request.
     * @param int $page One-based page. Values below one select the first page.
     *
     * @return list<array<array-key, mixed>>|array{results: array{}, status: int, engine?: string}
     */
    public function search(Site $site, string $query, int $maxResults, callable $shouldAbort, int $page = 1): array;
}
