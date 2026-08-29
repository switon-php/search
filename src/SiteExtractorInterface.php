<?php

declare(strict_types=1);

namespace Switon\Search;

use Switon\Core\Attribute\AiEntry;

/**
 * Turns one site response into rows using the site file's `item` spec.
 *
 * @see \Switon\Search\SiteExtractor
 */
#[AiEntry('site-extractor', 'extraction', 'scraping')]
interface SiteExtractorInterface
{
    /**
     * Mapped rows contain strings. A blank result after text cleanup tries the next alternative.
     * Keep a row if any field resolves. Without an item mapping, JSON rows retain their nested
     * values and HTML rows use the matching element's text as the title.
     *
     * @return list<array<array-key, mixed>>
     *
     * @throws Exception If cleanup is disabled, JSON decoding fails or the row selector is invalid.
     */
    public function extract(Site $site, string $document, string $documentUrl): array;
}
