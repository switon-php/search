# Design Rationale {#design-rationale}

Finding a source and querying a known source pose different problems. An open-web search should keep useful hits when an engine fails. A request to a specific catalog should tell the caller when that source requires authentication.

## See also {#see-also}

- [Guide](README.md#tools) — Choose a tool and define a site.
- [FAQ](faq.md#troubleshooting) — Diagnose missing results and authentication.

## Why separate search from reading? {#core-problem}

A model can compare titles, snippets and source URLs before spending context on entire pages. A profile can grant lookup alone or also expose `web_fetch`. Registering a tool makes it available for selection. The profile decides what the agent sees.

## Why interleave engines? {#ordering}

A single engine could fill the entire result budget. Switon takes one candidate per engine per round, preserving local order. When two URLs share a normalized key, the first hit supplies the title, snippet and engine. The key ignores common tracking parameters and keeps repeated query values. There is no cross-engine relevance score.

A search about CAPTCHA integration can contain the same words as a verification page. The filter looks for a challenge title or markup before discarding the page.

A host restriction applies before the merge. Checking the returned hostname avoids unrelated hits when an engine ignores `site:`. This sacrifices some coverage because the merger does not follow redirects to discover their destinations.

## Why describe a site in YAML? {#core-choice}

An API may rename a title field or use different URL templates for questions and articles. A site definition can express those differences with ordered alternatives and a `by` mapping. The agent keeps calling `site_search` with the same ID. Package defaults, app overrides and user overrides all feed the same catalog.

Use a site file when a request template and response mapping are enough. Open-web engines retain their own parsers for engine-specific markup and redirects. The HTML selector subset targets common result lists.

## Which layer decodes the page? {#encoding}

A browser can return UTF-8 text alongside the original server headers. Reapplying the declared charset can corrupt that text. The reader keeps valid UTF-8 from CDP and Playwright and uses charset hints for undecoded input. HTML examples inside JSON cannot set the document encoding.

## What happens when a source fails? {#trade-off}

Open-web engines run sequentially. A failure while building a request, fetching a page or parsing results leaves other engines available. An explicit cancellation stops the search. Sequential calls keep ordering predictable but a slow engine can delay the rest.

A curated site has no substitute. A non-200 response carries `status` and an empty `results` list. A transport failure raises an exception. A successful response with no usable rows is a separate outcome, so the agent can distinguish a mapping problem from an HTTP error.
