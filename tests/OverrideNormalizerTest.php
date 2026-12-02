<?php

declare(strict_types=1);

namespace Sernicola\Library\AiFriendly\Tests;

use PHPUnit\Framework\TestCase;
use Sernicola\Library\AiFriendly\Storage\Repository;

defined('_JEXEC') || define('_JEXEC', 1);

final class OverrideNormalizerTest extends TestCase
{
    public function testLineEndingsAreNormalizedAndTextTrimmed(): void
    {
        self::assertSame(['text' => "a\nb", 'mode' => 'replace'], Repository::normalizeOverride("a\r\nb ", 'replace'));
        self::assertSame("a\nb", Repository::normalizeOverride("a\rb", 'replace')['text']);
    }

    public function testWhitespaceOnlyTextIsEmpty(): void
    {
        self::assertSame('', Repository::normalizeOverride("   \n ", 'append')['text']);
    }

    public function testUnknownModeFallsBackToReplace(): void
    {
        self::assertSame('replace', Repository::normalizeOverride('x', 'boh')['mode']);
        self::assertSame('append', Repository::normalizeOverride('x', 'append')['mode']);
    }
}
