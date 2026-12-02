<?php

declare(strict_types=1);

namespace Sernicola\Library\AiFriendly\Tests;

use PHPUnit\Framework\TestCase;
use Sernicola\Library\AiFriendly\Markdown\Generator;

defined('_JEXEC') || define('_JEXEC', 1);

final class GeneratorTest extends TestCase
{
    public function testApplyOverrideReplacesAutomaticText(): void
    {
        self::assertSame('manuale', Generator::applyOverride('auto', ['text' => 'manuale', 'mode' => 'replace', 'modified' => '']));
    }

    public function testApplyOverrideAppendsAfterAutomaticText(): void
    {
        self::assertSame("auto\n\nmanuale", Generator::applyOverride('auto', ['text' => 'manuale', 'mode' => 'append', 'modified' => '']));
    }

    public function testApplyOverrideAppendKeepsManualWhenAutomaticIsEmpty(): void
    {
        self::assertSame('manuale', Generator::applyOverride('', ['text' => 'manuale', 'mode' => 'append', 'modified' => '']));
    }

    public function testApplyOverrideNullKeepsAutomatic(): void
    {
        self::assertSame('auto', Generator::applyOverride('auto', null));
    }

    public function testYamlEscapesStructuralCharactersAndNewlines(): void
    {
        $generator = new Generator([]);
        self::assertSame('"Name: value"', $generator->yamlEscape('Name: value'));
        self::assertSame('"Line one Line two"', $generator->yamlEscape("Line one\nLine two"));
        self::assertSame('Plain', $generator->yamlEscape('Plain'));
    }
}

