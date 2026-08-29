<?php

declare(strict_types=1);

namespace Switon\Search;

use Switon\Core\Attribute\AiEntry;

/**
 * Open-web search across HTML and JSON engines.
 *
 * Road-signs:
 * - search engine adapters: EngineInterface
 * - curated site search: SiteSearchInterface
 * - readable page content: WebFetchInterface
 * - browser-backed requests: WebFetcherInterface
 * - result URL deduplication: UrlNormalizer
 *
 * @see \Switon\Search\WebSearch
 * @see \Switon\Search\Web\EngineInterface
 * @see \Switon\Search\SiteSearchInterface
 * @see \Switon\Search\WebFetchInterface
 * @see \Switon\Core\WebFetcherInterface
 * @see \Switon\Search\Web\UrlNormalizer
 */
#[AiEntry('search', 'web-search', 'search-engine')]
interface WebSearchInterface
{
    /**
     * Only engines that support site queries run when a site is supplied.
     * The returned host must match the site or one of its subdomains. No redirect is followed.
     * Engine failures are isolated. No usable hits yields an empty list.
     *
     * @param int $maxResults Combined limit after deduplication, clamped to 1–80
     * @param callable(): bool $shouldAbort Return true to cancel the entire search
     *
     * @return list<array{title: string, url: string, snippet: string, engine: string}>
     *
     * @throws Exception For empty queries, invalid sites or cancellation
     */
    public function search(
        string $query,
        int $maxResults,
        callable $shouldAbort,
        ?string $lang = null,
        ?string $site = null,
    ): array;
}
