<?php

declare(strict_types=1);

namespace Sernicola\Library\AiFriendly\Tests;

use PHPUnit\Framework\TestCase;
use Sernicola\Library\AiFriendly\Markdown\Converter;

defined('_JEXEC') || define('_JEXEC', 1);

final class ConverterTest extends TestCase
{
    public function testPreservesSemanticMarkdown(): void
    {
        $html = '<h1>Title</h1><p>Hello <strong>world</strong> and <a href="https://example.test">link</a>.</p><blockquote>Quote</blockquote>';
        $markdown = (new Converter(true))->convert($html);
        self::assertStringContainsString('## Title', $markdown);
        self::assertStringContainsString('**world**', $markdown);
        self::assertStringContainsString('[link](https://example.test)', $markdown);
        self::assertStringContainsString('> Quote', $markdown);
    }

    public function testRemovesScriptsAndNoiseLinks(): void
    {
        $markdown = (new Converter())->convert('<script>alert(1)</script><p>Keep</p><a href="/more">Read more</a>');
        self::assertSame('Keep', $markdown);
    }

    public function testDropsYoothemeBuilderCommentContainingInnerComments(): void
    {
        $html = '<h2>Titolo</h2><p>Testo</p><!-- {"type":"layout","children":[{"props":{"content":"<div><!-- nota -->\n<p>x</p><script>var a=1;</script></div>"}}],"version":"5.0.55"} -->';
        $markdown = (new Converter(false))->convert($html);
        self::assertSame("## Titolo\n\nTesto", $markdown);
        self::assertStringNotContainsString('version', $markdown);
        self::assertStringNotContainsString('-->', $markdown);
    }

    public function testBuilderCommentDoesNotSwallowTextAndCommentsAfterIt(): void
    {
        $html = '<p>A</p><!-- {"type":"layout","x":"<div><!-- n --></div>","version":"5"} --><p>Campo</p><!--[if gte mso 9]><xml></xml><![endif]--><p>Fine</p>';
        self::assertSame("A\n\nCampo\n\nFine", (new Converter(false))->convert($html));
    }

    public function testHeadingKeepsWordsApartAtLineBreaks(): void
    {
        $markdown = (new Converter(false))->convert('<h1><strong>CLUSTER</strong><br />GRAPPOLO<br><strong>GRUPPO</strong></h1><p><a href="https://example.test/x"><strong>Uno</strong><br>Due</a></p>');
        self::assertStringContainsString('# CLUSTER GRAPPOLO GRUPPO', $markdown);
        self::assertStringContainsString('[Uno Due](https://example.test/x)', $markdown);
    }
}
