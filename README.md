# Switon Search Package

[![Search CI](https://img.shields.io/github/actions/workflow/status/switon-php/search/ci.yml?branch=main&label=Search%20CI)](https://github.com/switon-php/search/actions/workflows/ci.yml) [![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4)](https://www.php.net/)

Search across engines when you need sources. When you already know the right API or website, describe its request and results in YAML and let the same agent query it by name.

## Highlights

- Interleave results from different engines and remove duplicate URLs.
- Restrict an open-web query to a host and its subdomains, then fetch a selected page as Markdown.
- Add a site by mapping JSON fields or HTML elements to search results. The agent can discover its ID and pagination support.

## Installation

```bash
composer require switon/search
```

## Quick Start

For a profile that only needs the curated catalog, enable these tools.

```yaml
tools:
  - site_list
  - site_search
```

Call `site_list` with no arguments. The built-in `github` entry identifies GitHub repository search and reports `pagination: false`. Pass that ID to `site_search` with `{"site":"github","query":"php"}`. This site uses curl and needs no browser.

## Documentation

- [Guide](docs/README.md) — Which tools and fetcher does my agent need?
- [Design](docs/design.md) — Why do engine failures and site errors behave differently?
- [FAQ](docs/faq.md) — Why are results missing or links filtered out?

## License

MIT.
