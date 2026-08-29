# Search FAQ {#search-faq}

## Finding sources {#behavior}

### Why does the same site value work in only one tool? {#site-filter}

Use a hostname such as `github.com` with `web_search` and a registry ID such as `github` with `site_search`. Call `site_list` to discover IDs. A host filter checks the returned URL, including subdomains. It skips engines without site support and can drop an engine’s redirect link even when the destination would match.

### Does an empty web search mean there are no matches? {#all-engines-fail}

No. An engine may be unavailable, return a challenge or change its result markup. The tool warns when no hits survive. For exceptions, the PHP error log records the engine ID and exception class. A filtered query can also lose hits at the [host check](#site-filter).

### Why is text garbled even in raw mode? {#charset}

Check whether the driver returns original bytes or decoded text. Raw mode skips document formatting, but charset handling still runs. The built-in browser drivers identify their decoded responses with `engine` set to `cdp` or `playwright`.

### Why is the fetched page shorter than expected? {#fetch-url}

Check for a ceiling notice first. By default the service keeps up to 32 MiB of the response body after the driver returns. HTML conversion then selects readable content. Set `raw: true` to skip extraction and JSON formatting. Charset conversion and the cap still apply.

The tool applies a separate preview budget to `content`. With a thread data directory, oversized content can be saved for recall. Without one, only a clipped preview survives. Recall cannot recover bytes discarded by the service.

## Curated sites {#troubleshooting}

### Why does a successful request return no records? {#empty-site}

Check `response.each` against the actual document. For JSON it must select a list. For HTML it must match the repeated element. When `response.item` is present and non-empty, each result needs both a usable `title` and an HTTP(S) `url`. If a source sometimes returns a link without a host, provide a second URL field in the ordered alternatives.

### When should I ask the user to sign in? {#browser-site}

Check `status` and `engine`. A browser-backed `401` may require signing in to that browser session. A curl request does not use browser cookies. Check the API’s authentication requirements before retrying.

### Why does the first page work but the second fail? {#page-rejected}

The tool rejects later pages unless the site declares a positive `size`. The request must also use the API’s [paging parameters](README.md#requests). Setting `size` alone cannot advance a fixed URL.

### Why is an old site still listed after I removed its file? {#registry}

`reload()` overlays files on the existing registry. Restart the worker to rebuild the catalog from the remaining [site directories](README.md#registry).
