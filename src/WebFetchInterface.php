<?php

declare(strict_types=1);

namespace Switon\Search;

use Switon\Core\Attribute\AiEntry;

/**
 * Read one absolute HTTP(S) URL. Inspect status_code before treating the body as a successful page.
 *
 * Guidance: raw skips document conversion. The body cap and charset conversion still apply.
 *
 * Road-signs:
 * - raw HTTP or browser response: WebFetcherInterface
 * - HTML to Markdown: LlmHtmlInterface (switon/llm-html)
 * - oversized tool output: SpillerInterface (switon/tooling)
 * - source discovery: WebSearchInterface
 *
 * @see \Switon\Core\WebFetcherInterface
 * @see \Switon\LlmHtml\LlmHtmlInterface
 * @see \Switon\Search\Tool\WebFetchTool
 * @see \Switon\Tooling\SpillerInterface
 * @see \Switon\Search\WebSearchInterface
 */
#[AiEntry('web-fetch', 'fetch', 'read-url', 'web-page')]
interface WebFetchInterface
{
    /**
     * @param callable(): bool $shouldAbort Return true to cancel the request.
     *
     * @return array{url: string, status_code: int, content_type: string, title: string, format: string, content: string}
     *
     * @throws Exception If the URL lacks an HTTP(S) scheme or a host.
     */
    public function fetch(string $url, callable $shouldAbort, bool $raw = false): array;
}
