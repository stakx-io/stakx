<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\FrontMatter;

use allejo\stakx\Document\ContentItem;
use allejo\stakx\Exception\InvalidSyntaxException;
use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;

/**
 * @internal
 *
 * @coversNothing
 */
class FrontMatterFormatTest extends PHPUnit_Stakx_TestCase
{
    #[DoesNotPerformAssertions]
    public function testBlankLineAfterFrontMatter(): void
    {
        $expectedFormat = <<<'LINE'
            ---
            foo: bar
            ---

            Some content
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    #[DoesNotPerformAssertions]
    public function testNoBlankLineAfterFrontMatter(): void
    {
        $expectedFormat = <<<'LINE'
            ---
            foo: bar
            ---
            Some content
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    #[DoesNotPerformAssertions]
    public function testEmptyFrontMatter(): void
    {
        $expectedFormat = <<<'LINE'
            ---
            ---

            Some content
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    #[DoesNotPerformAssertions]
    public function testEmptyWithLineFrontMatter(): void
    {
        $expectedFormat = <<<'LINE'
            ---


            ---

            Some content
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    #[DoesNotPerformAssertions]
    public function testMultipleBlankLinesAfterFrontMatter(): void
    {
        $expectedFormat = <<<'LINE'
            ---
            foo: bar
            ---


            Some content
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    public function testNoNewLineAfterFrontMatterThrowsException(): void
    {
        $this->expectException(InvalidSyntaxException::class);
        $expectedFormat = <<<'LINE'
            ---
            foo: bar
            ---Some content
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    public function testNoNewLineAtBeginningOfFrontMatterThrowsException(): void
    {
        $this->expectException(InvalidSyntaxException::class);
        $expectedFormat = <<<'LINE'
            ---foo: bar
            ---

            Some content
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    public function testFrontMatterInOneLineThrowsException(): void
    {
        $this->expectException(InvalidSyntaxException::class);
        $expectedFormat = <<<'LINE'
            ---foo: bar---

            Some content
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    public function testNoNewLineBeforeFrontMatterClosesThrowsException(): void
    {
        $this->expectException(InvalidSyntaxException::class);
        $expectedFormat = <<<'LINE'
            ---
            foo: bar---

            Some content
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    public function testNoBodyThrowsException(): void
    {
        $this->expectException(InvalidSyntaxException::class);
        $expectedFormat = <<<'LINE'
            ---
            foo: bar---
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    public function testWhiteSpaceBodyThrowsException(): void
    {
        $this->expectException(InvalidSyntaxException::class);
        $expectedFormat = <<<'LINE'
            ---
            foo: bar---


            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    public function testEmptyFrontMatterOneLineThrowsException(): void
    {
        $this->expectException(InvalidSyntaxException::class);
        $expectedFormat = <<<'LINE'
            ------

            Some content
            LINE;

        $this->createFile(ContentItem::class, $expectedFormat);
    }

    private function createFile(string $classType, string $content)
    {
        $this->dummyFile
            ->setContent($content)
            ->at($this->rootDir)
        ;

        $url = $this->dummyFile->url();

        return new $classType($this->createFileObjectFromPath($url));
    }
}
