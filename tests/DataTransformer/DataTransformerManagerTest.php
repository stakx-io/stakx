<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\DataTransformer;

use allejo\stakx\DataTransformer\CsvTransformer;
use allejo\stakx\DataTransformer\DataTransformerManager;
use allejo\stakx\DataTransformer\JsonTransformer;
use allejo\stakx\DataTransformer\XmlTransformer;
use allejo\stakx\DataTransformer\YamlTransformer;
use allejo\stakx\Exception\UnsupportedDataTypeException;
use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
#[CoversNothing]
class DataTransformerManagerTest extends PHPUnit_Stakx_TestCase
{
    private ?DataTransformerManager $transformer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transformer = new DataTransformerManager();
        $this->transformer->addDataTransformers([
            new CsvTransformer(),
            new JsonTransformer(),
            new XmlTransformer(),
            new YamlTransformer(),
        ]);
    }

    #[DataProvider('provideCorrectTransformerCases')]
    public function testCorrectTransformer(string $class, string $extension): void
    {
        $this->assertInstanceOf($class, $this->transformer->getTransformer($extension));
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function provideCorrectTransformerCases(): iterable
    {
        return [
            [CsvTransformer::class, 'csv'],
            [JsonTransformer::class, 'json'],
            [XmlTransformer::class, 'xml'],
            [YamlTransformer::class, 'yaml'],
            [YamlTransformer::class, 'yml'],
        ];
    }

    public function testUnsupportedTransformerThrowsException(): void
    {
        $this->expectException(UnsupportedDataTypeException::class);

        $this->transformer->getTransformer('fake-extension');
    }
}
