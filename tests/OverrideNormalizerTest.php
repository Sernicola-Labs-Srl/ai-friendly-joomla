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

    public function testSameOverrideDetectsAnUnchangedSave(): void
    {
        $current = ['text' => 'a', 'mode' => 'replace', 'modified' => '2026-12-02 10:00:00'];
        self::assertTrue(Repository::sameOverride($current, ['text' => 'a', 'mode' => 'replace']));
        self::assertFalse(Repository::sameOverride($current, ['text' => 'b', 'mode' => 'replace']));
        self::assertFalse(Repository::sameOverride($current, ['text' => 'a', 'mode' => 'append']));
        self::assertTrue(Repository::sameOverride(null, ['text' => '', 'mode' => 'replace']));
        self::assertFalse(Repository::sameOverride(null, ['text' => 'a', 'mode' => 'replace']));
        self::assertFalse(Repository::sameOverride($current, ['text' => '', 'mode' => 'replace']));
    }

    public function testUnknownModeFallsBackToReplace(): void
    {
        self::assertSame('replace', Repository::normalizeOverride('x', 'boh')['mode']);
        self::assertSame('append', Repository::normalizeOverride('x', 'append')['mode']);
    }
}
