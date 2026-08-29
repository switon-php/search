<?php

declare(strict_types=1);

namespace Switon\Search\Tests\Unit\Web;

use ArrayObject;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use stdClass;
use Switon\Core\WebFetcherInterface;
use Switon\Search\Exception;
use Switon\Search\Web\Engine\BaiduEngine;
use Switon\Search\Web\Engine\BingEngine;
use Switon\Search\Web\Engine\GoogleEngine;
use Switon\Search\Web\Engine\ZhihuEngine;
use Switon\Search\Web\EngineInterface;
use Switon\Search\WebSearch;
use Switon\Testing\TestCase;

use function array_map;

#[CoversClass(WebSearch::class)]
class WebSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Engine URLs are built and parsed here; the transport itself is not under test.
        $this->container->set(
            \Switon\Core\WebFetcherInterface::class,
            new class () implements \Switon\Core\WebFetcherInterface {
                public function fetch(
                    string $url,
                    string $method = 'GET',
                    array $headers = [],
                    ?string $body = null,
                    array $options = [],
                ): array {
                    return ['status' => 200, 'headers' => [], 'body' => ''];
                }
            },
        );
    }

    public function testEmptyQueryRaises(): void
    {
        $search = $this->make(WebSearch::class);

        $this->expectException(Exception::class);
        $search->search('  ', 5, static fn (): bool => false);
    }

    public function testInvalidSiteRaises(): void
    {
        $search = $this->make(WebSearch::class);

        $this->expectException(Exception::class);
        $search->search('x', 5, static fn (): bool => false, null, 'not a host');
    }

    public function testMergeRoundRobinDedupesNormalizedUrls(): void
    {
        $search = new ProbeWebSearch([
            'baidu' => new HitEngine([
                ['title' => 'A', 'url' => 'https://www.example.com/a/', 'snippet' => 'a1'],
                ['title' => 'B', 'url' => 'https://example.com/b', 'snippet' => 'b1'],
            ]),
            'google' => new HitEngine([
                ['title' => 'A again', 'url' => 'https://example.com/a?utm_source=g', 'snippet' => 'a2'],
                ['title' => 'C', 'url' => 'https://example.com/c', 'snippet' => 'c1'],
            ]),
            'bing' => new HitEngine([
                ['title' => 'D', 'url' => 'https://example.com/d', 'snippet' => 'd1'],
            ]),
            'extra' => new HitEngine([
                ['title' => 'E', 'url' => 'https://www.example.com/e', 'snippet' => 'e1'],
            ]),
        ], new PageFetcher());

        $merged = $search->search('php', 10, static fn (): bool => false);

        $this->assertSame([
            ['url' => 'https://www.example.com/a/', 'engine' => 'baidu'],
            ['url' => 'https://example.com/d', 'engine' => 'bing'],
            ['url' => 'https://www.example.com/e', 'engine' => 'extra'],
            ['url' => 'https://example.com/b', 'engine' => 'baidu'],
            ['url' => 'https://example.com/c', 'engine' => 'google'],
        ], array_map(
            static fn (array $row): array => ['url' => $row['url'], 'engine' => $row['engine']],
            $merged,
        ));
    }

    public function testBingBuildUrlIncludesLang(): void
    {
        $url = $this->make(BingEngine::class)->buildUrl('php swoole', 10, 'zh-CN');

        $this->assertStringContainsString('q=php%20swoole', $url);
        $this->assertStringContainsString('setlang=zh-CN', $url);
        $this->assertStringContainsString('cc=CN', $url);
        $this->assertStringContainsString('mkt=zh-CN', $url);
    }

    public function testBingBuildUrlDefaultsToCnMarket(): void
    {
        $url = $this->make(BingEngine::class)->buildUrl('A股 行情', 10, null);

        $this->assertStringContainsString('setlang=zh-CN', $url);
        $this->assertStringContainsString('cc=CN', $url);
        $this->assertStringContainsString('mkt=zh-CN', $url);
    }

    public function testSiteQuerySupportFlags(): void
    {
        $this->assertTrue($this->make(BaiduEngine::class)->supportsSiteQuery());
        $this->assertTrue($this->make(GoogleEngine::class)->supportsSiteQuery());
        $this->assertTrue($this->make(BingEngine::class)->supportsSiteQuery());
    }

    public function testSiteQueryAppendedOnlyWhenEngineSupportsIt(): void
    {
        $recorded = new ArrayObject();
        $search = new ProbeWebSearch([
            'baidu' => new RecordingEngine(true, $recorded, 'baidu'),
            'nosite' => new RecordingEngine(false, $recorded, 'nosite'),
            'bing' => new RecordingEngine(true, $recorded, 'bing'),
        ], new PageFetcher());

        $search->search('malloc', 5, static fn (): bool => false, null, 'csdn.net');
        $this->assertSame('malloc site:csdn.net', $recorded['baidu']);
        $this->assertFalse($recorded->offsetExists('nosite'));
        $this->assertSame('malloc site:csdn.net', $recorded['bing']);

        $search->search('malloc site:csdn.net.evil', 5, static fn (): bool => false, null, 'csdn.net');
        $this->assertSame('malloc site:csdn.net.evil site:csdn.net', $recorded['baidu']);
    }

    public function testSiteChecksReturnedHostBeforeApplyingLimit(): void
    {
        $engine = new class ([
            ['title' => 'Not a subdomain', 'url' => 'https://notexample.com/a', 'snippet' => ''],
            ['title' => 'Wrong suffix', 'url' => 'https://example.com.test/b', 'snippet' => ''],
            ['title' => 'Unknown destination', 'url' => 'https://www.baidu.com/link?url=xyz', 'snippet' => ''],
            ['title' => 'Root', 'url' => 'https://example.com/c', 'snippet' => ''],
            ['title' => 'Subdomain', 'url' => 'https://Docs.Example.com/d', 'snippet' => ''],
        ]) extends HitEngine {
            public function supportsSiteQuery(): bool
            {
                return true;
            }
        };
        $search = new ProbeWebSearch(['test' => $engine], new PageFetcher());

        $results = $search->search('php', 2, static fn (): bool => false, site: 'example.com');

        $this->assertSame(['Root', 'Subdomain'], array_column($results, 'title'));
    }

    public function testFailedBuildAndParseDoNotDiscardOtherEngines(): void
    {
        $brokenBuild = $this->createStub(EngineInterface::class);
        $brokenBuild->method('buildUrl')->willThrowException(new RuntimeException('build failed'));
        $brokenParse = $this->createStub(EngineInterface::class);
        $brokenParse->method('parse')->willThrowException(new RuntimeException('parse failed'));
        $search = new ProbeWebSearch([
            'one' => new HitEngine([['title' => 'First', 'url' => 'https://example.org/1', 'snippet' => '']]),
            'build' => $brokenBuild,
            'parse' => $brokenParse,
            'two' => new HitEngine([['title' => 'Last', 'url' => 'https://example.org/2', 'snippet' => '']]),
        ], new PageFetcher());

        $log = $this->captureErrors(function () use ($search): void {
            $results = $search->search('private query', 2, static fn (): bool => false);
            $this->assertSame(['First', 'Last'], array_column($results, 'title'));
        });

        $this->assertStringContainsString('engine build failed: RuntimeException', $log);
        $this->assertStringContainsString('engine parse failed: RuntimeException', $log);
        $this->assertStringNotContainsString('private query', $log);
    }

    public function testCancellationDuringThrowingFetchStopsEvenTheLastEngine(): void
    {
        $cancelled = false;
        $fetcher = $this->createStub(WebFetcherInterface::class);
        $fetcher->method('fetch')->willReturnCallback(static function () use (&$cancelled): never {
            $cancelled = true;
            throw new RuntimeException('cancelled');
        });
        $search = new ProbeWebSearch(['test' => new HitEngine([])], $fetcher);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Web search aborted');
        $search->search('php', 2, static function () use (&$cancelled): bool {
            return $cancelled;
        });
    }

    public function testHtmlSearchResultsCanDiscussChallengePages(): void
    {
        $fetcher = $this->createStub(WebFetcherInterface::class);
        $fetcher->method('fetch')->willReturn([
            'status' => 200,
            'headers' => [],
            'body' => '<title>百度安全验证 - Search</title><li class="b_algo"><h2><a href="https://example.org/">g-recaptcha guide</a></h2></li>',
        ]);
        $search = new ProbeWebSearch(['bing' => new BingEngine()], $fetcher);

        $hits = $search->search('百度安全验证', 1, static fn (): bool => false);

        $this->assertSame(['g-recaptcha guide'], array_column($hits, 'title'));
    }

    public function testJsonHitMentioningCaptchaIsNotAChallengePage(): void
    {
        $fetcher = $this->createStub(WebFetcherInterface::class);
        $fetcher->method('fetch')->willReturn([
            'status' => 200,
            'headers' => [],
            'body' => ' {"data":[{"type":"question","id":"12","title":"How to initialize g-recaptcha?"}]}',
        ]);
        $search = new ProbeWebSearch(['zhihu' => $this->make(ZhihuEngine::class)], $fetcher);

        $results = $search->search('g-recaptcha', 1, static fn (): bool => false);

        $this->assertSame(['How to initialize g-recaptcha?'], array_column($results, 'title'));
    }

    public function testHttpErrorAndChallengeDoNotBecomeHits(): void
    {
        $this->container->set(
            \Switon\Core\WebFetcherInterface::class,
            new class () implements \Switon\Core\WebFetcherInterface {
                public function fetch(
                    string $url,
                    string $method = 'GET',
                    array $headers = [],
                    ?string $body = null,
                    array $options = [],
                ): array {
                    return [
                        'status' => 500,
                        'headers' => [],
                        'body' => '<html><body><div class="c-container"><h3><a href="https://example.com/a">Alpha</a></h3></div><p>recaptcha</p></body></html>',
                    ];
                }
            },
        );

        $this->assertSame([], $this->make(WebSearch::class)->search('php', 5, static fn (): bool => false));
    }

    public function testAbortDuringFetchRaises(): void
    {
        $flag = new stdClass();
        $flag->abort = false;
        $this->container->set(
            \Switon\Core\WebFetcherInterface::class,
            new class ($flag) implements \Switon\Core\WebFetcherInterface {
                public function __construct(public stdClass $flag)
                {
                }

                public function fetch(
                    string $url,
                    string $method = 'GET',
                    array $headers = [],
                    ?string $body = null,
                    array $options = [],
                ): array {
                    $this->flag->abort = true;

                    return ['status' => 200, 'headers' => [], 'body' => '<html></html>'];
                }
            },
        );

        $this->expectException(Exception::class);
        $this->make(WebSearch::class)->search('php', 5, static fn (): bool => $flag->abort);
    }

    public function testChallengePageIsNotParsed(): void
    {
        $this->container->set(
            \Switon\Core\WebFetcherInterface::class,
            new class () implements \Switon\Core\WebFetcherInterface {
                public function fetch(
                    string $url,
                    string $method = 'GET',
                    array $headers = [],
                    ?string $body = null,
                    array $options = [],
                ): array {
                    return [
                        'status' => 200,
                        'headers' => [],
                        'body' => '<html><title>百度安全验证</title><div class="c-container"><h3><a href="https://example.com/a">Alpha</a></h3></div></html>',
                    ];
                }
            },
        );

        $this->assertSame([], $this->make(WebSearch::class)->search('php', 5, static fn (): bool => false));
    }

    public function testBlankLangIsIgnoredAndAParsedPageIsMerged(): void
    {
        $this->container->set(
            \Switon\Core\WebFetcherInterface::class,
            new class () implements \Switon\Core\WebFetcherInterface {
                public function fetch(
                    string $url,
                    string $method = 'GET',
                    array $headers = [],
                    ?string $body = null,
                    array $options = [],
                ): array {
                    $html = str_contains($url, 'baidu.com')
                        ? '<html><body><div class="c-container"><h3><a href="https://example.com/a">Alpha</a></h3></div>'
                            . '<div class="c-container"><h3><a href="https://example.com/b">Beta</a></h3></div></body></html>'
                        : '';

                    return ['status' => 200, 'headers' => [], 'body' => $html];
                }
            },
        );

        $rows = $this->make(WebSearch::class)->search('php', 1, static fn (): bool => false, '  ');

        $this->assertSame('https://example.com/a', $rows[0]['url']);
        $this->assertSame('baidu', $rows[0]['engine']);
    }

    public function testAbortBeforeFetchRaises(): void
    {
        $this->expectException(Exception::class);
        $this->make(WebSearch::class)->search('php', 5, static fn (): bool => true);
    }

    public function testAThrowingEngineIsSkipped(): void
    {
        $this->container->set(
            \Switon\Core\WebFetcherInterface::class,
            new class () implements \Switon\Core\WebFetcherInterface {
                public function fetch(
                    string $url,
                    string $method = 'GET',
                    array $headers = [],
                    ?string $body = null,
                    array $options = [],
                ): array {
                    throw new RuntimeException('down');
                }
            },
        );

        $log = $this->captureErrors(function (): void {
            $rows = $this->make(WebSearch::class)->search('php', 5, static fn (): bool => false, site: 'github.com');
            $this->assertSame([], $rows);
        });
        $this->assertStringContainsString('engine baidu failed: RuntimeException', $log);
        $this->assertStringNotContainsString('down', $log);
    }

    protected function captureErrors(callable $run): string
    {
        $file = tempnam(sys_get_temp_dir(), 'search-');
        $this->assertIsString($file);
        $previous = ini_set('error_log', $file);
        try {
            $run();

            return (string) file_get_contents($file);
        } finally {
            ini_set('error_log', $previous ?: '');
            unlink($file);
        }
    }
}

/** @internal */
class RecordingEngine implements \Switon\Search\Web\EngineInterface
{
    public function __construct(
        protected bool $supportsSite,
        protected ArrayObject $recorded,
        protected string $id,
    ) {
    }

    public function supportsSiteQuery(): bool
    {
        return $this->supportsSite;
    }

    public function pageSize(): int
    {
        return 10;
    }

    public function buildUrl(string $query, int $maxResults, ?string $lang): string
    {
        $this->recorded[$this->id] = $query;

        return 'https://example.test/' . $this->id;
    }

    public function parse(string $body, int $maxResults): array
    {
        return [];
    }
}

/** Object engines cannot go through `#[Autowired(instances: true)]`, which accepts service ids only. */
class ProbeWebSearch extends WebSearch
{
    /** @param array<string, EngineInterface> $engines */
    public function __construct(array $engines, WebFetcherInterface $webFetcher)
    {
        $this->engines = $engines;
        $this->webFetcher = $webFetcher;
    }
}

class PageFetcher implements WebFetcherInterface
{
    public function fetch(
        string $url,
        string $method = 'GET',
        array $headers = [],
        ?string $body = null,
        array $options = [],
    ): array {
        return ['status' => 200, 'headers' => [], 'body' => '<html>ok</html>'];
    }
}

class HitEngine implements EngineInterface
{
    /** @param list<array{title: string, url: string, snippet: string}> $hits */
    public function __construct(protected array $hits)
    {
    }

    public function supportsSiteQuery(): bool
    {
        return false;
    }

    public function pageSize(): int
    {
        return 10;
    }

    public function buildUrl(string $query, int $maxResults, ?string $lang): string
    {
        return 'https://example.test/hits';
    }

    public function parse(string $body, int $maxResults): array
    {
        return $this->hits;
    }
}
