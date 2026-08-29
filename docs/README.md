# Search Package {#search-package}

Use `web_search` to find sources, then `web_fetch` to read the ones worth adding to the conversation. If the source is already known, `site_search` can query its API or HTML page directly. A site file describes how to turn the response into records.

**Key features:**

- Interleave engine results while keeping each engine’s order and removing duplicate URLs.
- Keep agent permissions in the profile and site-specific request details in YAML.
- Run ordinary API searches through curl. Use a browser for pages that need rendering or a signed-in session.

## Installation {#installation}

Use PHP 8.3+ with curl, DOM, JSON, libxml and mbstring.

```bash
composer require switon/search
```

For `web_search`, `web_fetch` and browser-backed sites, bind `Switon\Core\WebFetcherInterface`. Installing `switon/webfetcher` with `switon/cdp` supplies the Chrome implementation. Without CDP, `switon/webfetcher` can use `switon/mcp-client` with Playwright. Catalog lookup and curl-only sites work without that binding.

## Quick Start {#quick-start}

The package registers four tools. Expose only the ones the agent needs in its profile.

```yaml
tools:
  - site_list
  - site_search
```

Call `site_list` with `{}`. Each entry has an `id`, `label` and `pagination` flag. To search the built-in GitHub repository catalog, pass this object to `site_search`.

```json
{"site":"github","query":"php"}
```

Read `results` on the response. The built-in mapping takes the repository name from `full_name` or `name`, the link from `html_url` and the optional snippet from `description`. The tool also returns `site`, `query` and `page`.

## Core Concepts {#core-concepts}

### Which tool should the agent call? {#tools}

| Tool | Arguments | Result |
| --- | --- | --- |
| `site_list` | None | Registered sites sorted by ID |
| `site_search` | `site` (registry ID), `query`, optional `page` | One page of records from that source |
| `web_search` | `query`, optional `site` (hostname) and `lang` | Interleaved results with title, URL, snippet and source engine |
| `web_fetch` | Absolute HTTP(S) `url`, optional `raw` | `status_code`, `content_type`, `url`, `title`, `format` and `content` |

For open-web lookup, add `web_search` and `web_fetch` to the profile. Use `{"query":"releases","site":"github.com"}` to restrict returned URLs to `github.com` and its subdomains. Engines without site support are skipped, including Zhihu. A query without a host can use Baidu, Google, Bing and Zhihu. Bing defaults to `zh-CN` when `lang` is absent.

Check `status_code` before using fetched content. HTML goes through `switon/llm-html` and JSON is formatted when possible. `raw: true` skips those conversions. The [body cap and tool budget](faq.md#fetch-url) still apply.

### Where do site IDs come from? {#registry}

At boot, package directories in `extra.switon.sites` load first. Then `Sites::reload()` reads `*.yml` in `@resources/sites` followed by `~/.switon/sites`. A later definition replaces an earlier one with the same ID. Reloading keeps registered entries that no file replaces.

`site_list` and the `site_search` schema read the same registry. A file named `docs.yml` defaults to ID `docs` unless it declares `id`.

### How do I describe a site? {#site-file}

The built-in `github.yml` maps a JSON array to search hits.

```yaml
id: github
description: GitHub repository search.
request: https://api.github.com/search/repositories?q={keyword}&per_page=10
response:
  kind: json
  each: items
  item:
    title:
      - full_name
      - name
    url: html_url
    snippet: description
```

`{keyword}` is percent-encoded. A non-empty `response` mapping is required for extraction. Set `response.kind` to `json` for a JSON API or use `html` for a document. For JSONP, set the top-level `jsonp` to the callback name.

| Input | `response.each` | Field paths inside `response.item` |
| --- | --- | --- |
| JSON | Dot path to an array, or `.` for a top-level array | Dot paths relative to each row |
| HTML | CSS selector for repeated elements | Relative selectors for text, `a@href` for a link or `@href` for the current element |

For example, these rules extract links from repeated HTML cards.

```yaml
response:
  kind: html
  each: div.card
  item:
    title: a.title
    url: a.title[href]@href
```

A list of alternatives is tried in order. Missing values, arrays, `null`, `false`, numeric zero and empty text fall through. The string `"0"` is usable. Text is entity-decoded, stripped of tags and trimmed. A missing field is omitted. With an `item` mapping, `site_search` requires both `title` and `url`. Without `item`, it keeps JSON rows including nested fields, or returns each HTML match’s text as `title`.

### How do I build links for different kinds of records? {#links}

A `by` field selects an alternative from the value at a path. The `_` entry is the fallback. This example belongs under `response.item`.

```yaml
url:
  by: object.type
  article: https://zhuanlan.zhihu.com/p/{object.id}
  answer: https://www.zhihu.com/question/{object.question.id}/answer/{object.id}
  people: https://www.zhihu.com/people/{object.url_token}
  _: "{object.url}"
```

A missing placeholder skips the template. URL templates encode each substituted path segment while retaining slashes. A whole placeholder such as `"{object.url}"` reads an existing URL directly. Relative links use the document URL, including the final curl redirect destination. A URL mapping can set `value`, override `base` or upgrade HTTP with `https: true`. Fragment-only links, unsupported schemes and absolute or scheme-relative links without a host fall through to the next alternative.

### How do pagination and rendering work? {#requests}

- Set a positive `size` when the request supports paging. `page` starts at 1. Values below 1 select the first page. The tool rejects later pages without pagination support.
- In `request`, `{limit}` is the smaller of the site size and the call limit when a size is set. `{offset}` is `(page - 1) × limit`. Use `{page}` for one-based APIs.
- A `ready` selector requests a browser capture after a match. With `fetch: browser` and a `referer` template, the browser instead requests the API from its origin with that header and skips the selector wait. Otherwise ordinary sites default to curl.

## Configuration {#configuration}

To shorten the wait for each engine, configure the per-engine timeout in seconds in `switon.yml`. The total search can take longer because the engines run sequentially.

```yaml
Switon\Search\WebSearchInterface:
  timeout: 8
```

### Option Discovery {#option-discovery}

Run:

```bash
bash bin/console config:options 'Switon\Search\WebSearchInterface'
```

Query `Switon\Search\SiteSearchInterface` or `Switon\Search\WebFetchInterface` the same way for the other two services.

## Keep in Mind {#keep-in-mind}

- `site: github` selects a registry entry in `site_search`. `site: github.com` restricts returned hosts in `web_search`.
- The built-in Zhihu site includes people. The open-web Zhihu engine selects questions, articles and answers.

## Next {#next}

- [FAQ](faq.md#search-faq) — Diagnose missing hits, authentication and output limits.
- [Design rationale](design.md#design-rationale) — Understand result ordering and failure handling.
