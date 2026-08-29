<?php

declare(strict_types=1);

namespace Switon\Search\Tests\Unit;

use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Switon\Search\CssToXPath;

/**
 * Selector mapping from ManaPHP tests/DomCssToXPathTest.php.
 */
class CssToXPathTest extends TestCase
{
    #[DataProvider('selectors')]
    public function testTransform(string $css, string $xpath): void
    {
        $this->assertSame($xpath, (new CssToXPath())->transform($css));
    }

    #[DataProvider('domSelectors')]
    public function testSelectorsMatchOnlyTheExpectedLinks(string $selector, string $expected): void
    {
        $dom = new DOMDocument();
        $dom->loadHTML(<<<'HTML'
<body><div class="title">
<a class="title" href="/docs/report.pdf">A</a>
<span><a class="title" href="/docs/report.pdf.txt">B</a></span>
<a href="/docs/report.txt">C</a>
<a class="title">D</a>
</div></body>
HTML);
        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query((new CssToXPath())->transform($selector));
        $this->assertNotFalse($nodes);
        $text = '';
        foreach ($nodes as $node) {
            $text .= $node->textContent;
        }

        $this->assertSame($expected, $text);
    }

    #[TestWith([':empty', 'span', ''])]
    #[TestWith(['p:contains("New York")', 'p', 'New York'])]
    #[TestWith(['a[title="A,B"]', 'a', 'C'])]
    #[TestWith(['p:first-child', 'p', 'Only'])]
    #[TestWith(['p:last-child', 'p', 'Only'])]
    #[TestWith(['p:only-child', 'p', 'Only'])]
    public function testSelectorMatchesTheExpectedElement(string $selector, string $tag, string $text): void
    {
        $dom = new DOMDocument();
        $dom->loadHTML('<div><span></span><p>New York</p><a title="A,B">C</a></div><div><p>Only</p></div>');
        $xpath = new DOMXPath($dom);

        $nodes = $xpath->query((new CssToXPath())->transform($selector));

        $this->assertNotFalse($nodes);
        $this->assertCount(1, $nodes);
        $this->assertSame($tag, $nodes->item(0)->nodeName);
        $this->assertSame($text, $nodes->item(0)->textContent);
    }

    /** @return array<string, array{string, string}> */
    public static function domSelectors(): array
    {
        return [
            'direct class' => ['div > .title', 'AD'],
            'descendant class' => ['div .title', 'ABD'],
            'presence' => ['[href]', 'ABC'],
            'class and presence' => ['a.title[href]', 'AB'],
            'mixed child and descendant' => ['div > span a.title[href]', 'B'],
            'direct and suffix' => ['div> a.title[href$=".pdf"]', 'A'],
            'suffix alternatives' => ['a[href$=".pdf|.txt"]', 'ABC'],
            'suffix conjunction' => ['a[href$=".txt&.pdf.txt"]', 'B'],
            'text suffix' => ['a[$=B]', 'B'],
        ];
    }

    public function testRelativeQueryStartsAtTheCurrentNode(): void
    {
        $css = new CssToXPath();

        $this->assertSame(
            ".//*[contains(concat(' ', normalize-space(@class), ' '), ' error ')]",
            $css->transform('.error', true),
        );
        $this->assertSame('.//h3//a', $css->transform('h3 a', true));
        $this->assertSame('.//div/span', $css->transform('div > span', true));
        $this->assertSame('.//div|.//span', $css->transform('div, span', true));
    }

    /** @return array<string, array{string, string}> */
    public static function selectors(): array
    {
        $cases = [
            '*' => '//*',
            'div' => '//div',
            'a' => '//a',
            'span' => '//span',
            'h2' => '//h2',

            '.error' => "//*[contains(concat(' ', normalize-space(@class), ' '), ' error ')]",
            'div.error' => "//div[contains(concat(' ', normalize-space(@class), ' '), ' error ')]",
            'label.required' => "//label[contains(concat(' ', normalize-space(@class), ' '), ' required ')]",
            'label.error.required' => "//label[contains(concat(' ', normalize-space(@class), ' '), ' error ')][contains(concat(' ', normalize-space(@class), ' '), ' required ')]",

            '#content' => "//*[@id='content']",
            'div#nav' => "//div[@id='nav']",

            'div[bar]' => '//div[@bar]',
            'div[bar|xyz]' => '//div[@bar or @xyz]',
            'div[bar&xyz]' => '//div[@bar and @xyz]',

            'div[bar=baz]' => "//div[@bar='baz']",
            'div[bar="baz"]' => "//div[@bar='baz']",
            "div[bar='baz']" => "//div[@bar='baz']",
            'div[bar="baz|xyz"]' => "//div[@bar='baz' or @bar='xyz']",
            'div[bar="baz&xyz"]' => "//div[@bar='baz' and @bar='xyz']",

            'div[bar~=baz]' => "//div[contains(concat(' ', normalize-space(@bar), ' '), ' baz ')]",
            'div[bar~="baz"]' => "//div[contains(concat(' ', normalize-space(@bar), ' '), ' baz ')]",
            'div[bar~="baz|xyz"]' => "//div[contains(concat(' ', normalize-space(@bar), ' '), ' baz ') or contains(concat(' ', normalize-space(@bar), ' '), ' xyz ')]",
            'div[bar~="baz&xyz"]' => "//div[contains(concat(' ', normalize-space(@bar), ' '), ' baz ') and contains(concat(' ', normalize-space(@bar), ' '), ' xyz ')]",

            'div[bar|=baz]' => "//div[@bar='baz' or starts-with(@bar,'baz-')]",
            'div[bar|="baz"]' => "//div[@bar='baz' or starts-with(@bar,'baz-')]",
            'div[bar|="baz|xyz"]' => "//div[(@bar='baz' or starts-with(@bar,'baz-')) or (@bar='xyz' or starts-with(@bar,'xyz-'))]",
            'div[bar|="baz&xyz"]' => "//div[(@bar='baz' or starts-with(@bar,'baz-')) and (@bar='xyz' or starts-with(@bar,'xyz-'))]",

            'div[bar!=baz]' => "//div[not(@bar) or @bar!='baz']",
            'div[bar!="baz"]' => "//div[not(@bar) or @bar!='baz']",
            'div[bar!="baz|xyz"]' => "//div[(not(@bar) or @bar!='baz') or (not(@bar) or @bar!='xyz')]",
            'div[bar!="baz&xyz"]' => "//div[(not(@bar) or @bar!='baz') and (not(@bar) or @bar!='xyz')]",

            'div[bar^=baz]' => "//div[starts-with(@bar, 'baz')]",
            'div[bar^="baz"]' => "//div[starts-with(@bar, 'baz')]",
            'div[bar^="baz|xyz"]' => "//div[starts-with(@bar, 'baz') or starts-with(@bar, 'xyz')]",
            'div[bar^="baz&xyz"]' => "//div[starts-with(@bar, 'baz') and starts-with(@bar, 'xyz')]",

            'div[bar*=baz]' => "//div[contains(@bar, 'baz')]",
            'div[bar*="baz"]' => "//div[contains(@bar, 'baz')]",
            'div[bar*="baz|xyz"]' => "//div[contains(@bar, 'baz') or contains(@bar, 'xyz')]",
            'div[bar*="baz&xyz"]' => "//div[contains(@bar, 'baz') and contains(@bar, 'xyz')]",

            'div[=baz]' => "//div[text()='baz']",
            'div[="baz"]' => "//div[text()='baz']",
            'div[="baz|xyz"]' => "//div[text()='baz' or text()='xyz']",
            'div[="baz&xyz"]' => "//div[text()='baz' and text()='xyz']",

            'div[~=baz]' => "//div[contains(concat(' ', normalize-space(text()), ' '), ' baz ')]",
            'div[~="baz"]' => "//div[contains(concat(' ', normalize-space(text()), ' '), ' baz ')]",
            'div[~="baz|xyz"]' => "//div[contains(concat(' ', normalize-space(text()), ' '), ' baz ') or contains(concat(' ', normalize-space(text()), ' '), ' xyz ')]",
            'div[~="baz&xyz"]' => "//div[contains(concat(' ', normalize-space(text()), ' '), ' baz ') and contains(concat(' ', normalize-space(text()), ' '), ' xyz ')]",

            'div[^=baz]' => "//div[starts-with(text(), 'baz')]",
            'div[^="baz"]' => "//div[starts-with(text(), 'baz')]",
            'div[^="baz|xyz"]' => "//div[starts-with(text(), 'baz') or starts-with(text(), 'xyz')]",
            'div[^="baz&xyz"]' => "//div[starts-with(text(), 'baz') and starts-with(text(), 'xyz')]",

            'div[*=baz]' => "//div[contains(text(), 'baz')]",
            'div[*="baz"]' => "//div[contains(text(), 'baz')]",
            'div[*="baz|xyz"]' => "//div[contains(text(), 'baz') or contains(text(), 'xyz')]",
            'div[*="baz&xyz"]' => "//div[contains(text(), 'baz') and contains(text(), 'xyz')]",

            'div > span' => '//div/span',

            'foo|bar' => '//foo|bar',

            'div>.foo' => "//div/*[contains(concat(' ', normalize-space(@class), ' '), ' foo ')]",
            'div > .foo' => "//div/*[contains(concat(' ', normalize-space(@class), ' '), ' foo ')]",
            'div>.foo.bar' => "//div/*[contains(concat(' ', normalize-space(@class), ' '), ' foo ')][contains(concat(' ', normalize-space(@class), ' '), ' bar ')]",
            'div.bar span' => "//div[contains(concat(' ', normalize-space(@class), ' '), ' bar ')]//span",
            'div > p.first' => "//div/p[contains(concat(' ', normalize-space(@class), ' '), ' first ')]",
            'a[rel="include"]' => "//a[@rel='include']",
            "a[rel='include']" => "//a[@rel='include']",
            'a[rel=include]' => "//a[@rel='include']",

            'p:first' => '//p[1]',
            'p:last' => '//p[last()]',
            'p:even' => '//p[position() mod 2 = 0]',
            'p:odd' => '//p[position() mod 2 = 1]',

            'p:eq(0)' => '//p[1]',
            'p:eq(1)' => '//p[2]',
            'p:eq(-1)' => '//p[last()]',

            'p:gt(0)' => '//p[position()>1]',
            'p:gt(1)' => '//p[position()>2]',
            'p:gt(-1)' => '//p[position()>last()-1]',

            'p:lt(0)' => '//p[position()<1]',
            'p:lt(1)' => '//p[position()<2]',
            'p:lt(-1)' => '//p[position()<last()-1]',

            ':not(li[href="#"])' => "//not(li[@href='#'])",

            ':header' => '//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]',
            ':contains("manaphp")' => "//*[contains(.,'manaphp')]",
            ':empty' => '//*[not(* or text())]',

            'p:only-child' => '//p[not(preceding-sibling::* or following-sibling::*)]',
            'p:first-child' => '//p[not(preceding-sibling::*)]',
            'p:last-child' => '//p[not(following-sibling::*)]',
        ];

        $provided = [];
        foreach ($cases as $css => $xpath) {
            $provided[$css] = [$css, $xpath];
        }

        return $provided;
    }
}
