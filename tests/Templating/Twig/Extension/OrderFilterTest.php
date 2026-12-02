<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\Templating\Twig\Extension;

use allejo\stakx\Templating\Twig\Extension\OrderFilter;
use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
#[CoversNothing]
class OrderFilterTest extends PHPUnit_Stakx_TestCase
{
    /**
     * @param array<mixed> $dataset
     */
    #[DataProvider('dataProvider_singleLevelArray')]
    public function testOrderFilterAscOnArray(array $dataset): void
    {
        $orderFilter = new OrderFilter();
        $result = $orderFilter($dataset, 'sort');
        $expected = [
            [
                'name' => 'Whee',
                'sort' => 0,
            ],
            [
                'name' => 'Side order of fries',
                'sort' => 3,
            ],
            [
                'name' => 'super size me',
                'sort' => 10,
            ],
            [
                'name' => 'Order of Bacon',
                'sort' => 30,
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    /**
     * @param array<mixed> $dataset
     */
    #[DataProvider('dataProvider_singleLevelArray')]
    public function testOrderFilterDescOnArray(array $dataset): void
    {
        $orderFilter = new OrderFilter();
        $result = $orderFilter($dataset, 'sort', 'DESC');
        $expected = [
            [
                'name' => 'Order of Bacon',
                'sort' => 30,
            ],
            [
                'name' => 'super size me',
                'sort' => 10,
            ],
            [
                'name' => 'Side order of fries',
                'sort' => 3,
            ],
            [
                'name' => 'Whee',
                'sort' => 0,
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    /**
     * @param array<mixed> $dataset
     */
    #[DataProvider('dataProvider_singleLevelArray')]
    public function testOrderFilterAscOnArrayCaseSensitive(array $dataset): void
    {
        $orderFilter = new OrderFilter();
        $result = $orderFilter($dataset, 'name', 'ASC');
        $expected = [
            [
                'name' => 'Order of Bacon',
                'sort' => 30,
            ],
            [
                'name' => 'Side order of fries',
                'sort' => 3,
            ],
            [
                'name' => 'Whee',
                'sort' => 0,
            ],
            [
                'name' => 'super size me',
                'sort' => 10,
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    /**
     * @param array<mixed> $dataset
     */
    #[DataProvider('dataProvider_singleLevelArray')]
    public function testOrderFilterDescOnArrayCaseSensitive(array $dataset): void
    {
        $orderFilter = new OrderFilter();
        $result = $orderFilter($dataset, 'name', 'DESC');
        $expected = [
            [
                'name' => 'super size me',
                'sort' => 10,
            ],
            [
                'name' => 'Whee',
                'sort' => 0,
            ],
            [
                'name' => 'Side order of fries',
                'sort' => 3,
            ],
            [
                'name' => 'Order of Bacon',
                'sort' => 30,
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    /**
     * @param array<mixed> $dataset
     */
    #[DataProvider('dataProvider_singleLevelArray')]
    public function testOrderFilterAscOnArrayCaseInsensitive(array $dataset): void
    {
        $orderFilter = new OrderFilter();
        $result = $orderFilter($dataset, 'name', 'ASC', true);
        $expected = [
            [
                'name' => 'Order of Bacon',
                'sort' => 30,
            ],
            [
                'name' => 'Side order of fries',
                'sort' => 3,
            ],
            [
                'name' => 'super size me',
                'sort' => 10,
            ],
            [
                'name' => 'Whee',
                'sort' => 0,
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    /**
     * @param array<mixed> $dataset
     */
    #[DataProvider('dataProvider_singleLevelArray')]
    public function testOrderFilterDescOnArrayCaseInsensitive(array $dataset): void
    {
        $orderFilter = new OrderFilter();
        $result = $orderFilter($dataset, 'name', 'DESC', true);
        $expected = [
            [
                'name' => 'Whee',
                'sort' => 0,
            ],
            [
                'name' => 'super size me',
                'sort' => 10,
            ],
            [
                'name' => 'Side order of fries',
                'sort' => 3,
            ],
            [
                'name' => 'Order of Bacon',
                'sort' => 30,
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function dataProvider_singleLevelArray(): iterable
    {
        return [
            [
                [
                    [
                        'name' => 'Order of Bacon',
                        'sort' => 30,
                    ],
                    [
                        'name' => 'Whee',
                        'sort' => 0,
                    ],
                    [
                        'name' => 'Side order of fries',
                        'sort' => 3,
                    ],
                    [
                        'name' => 'super size me',
                        'sort' => 10,
                    ],
                ],
            ],
        ];
    }

    /**
     * @param array<mixed> $dataset
     */
    #[DataProvider('dataProvider_multiLevelArray')]
    public function testOrderFilterAscNestedArray(array $dataset): void
    {
        $orderFilter = new OrderFilter();
        $result = $orderFilter($dataset, 'metadata.sort');
        $expected = [
            [
                'name' => 'Whee',
                'metadata' => [
                    'sort' => 0,
                ],
            ],
            [
                'name' => 'Side order of fries',
                'metadata' => [
                    'sort' => 3,
                ],
            ],
            [
                'name' => 'Order of Bacon',
                'metadata' => [
                    'sort' => 30,
                ],
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    /**
     * @param array<mixed> $dataset
     */
    #[DataProvider('dataProvider_multiLevelArray')]
    public function testOrderFilterDescNestedArray(array $dataset): void
    {
        $orderFilter = new OrderFilter();
        $result = $orderFilter($dataset, 'metadata.sort', 'DESC');
        $expected
        = $expected = [
            [
                'name' => 'Order of Bacon',
                'metadata' => [
                    'sort' => 30,
                ],
            ],
            [
                'name' => 'Side order of fries',
                'metadata' => [
                    'sort' => 3,
                ],
            ],
            [
                'name' => 'Whee',
                'metadata' => [
                    'sort' => 0,
                ],
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function dataProvider_multiLevelArray(): iterable
    {
        return [
            [
                [
                    [
                        'name' => 'Order of Bacon',
                        'metadata' => [
                            'sort' => 30,
                        ],
                    ],
                    [
                        'name' => 'Whee',
                        'metadata' => [
                            'sort' => 0,
                        ],
                    ],
                    [
                        'name' => 'Side order of fries',
                        'metadata' => [
                            'sort' => 3,
                        ],
                    ],
                ],
            ],
        ];
    }

    #[DataProvider('keyProvider')]
    public function testOrderFilterOnFrontMatterNumericAsc(string $sortKey): void
    {
        $books = $this->bookCollectionProvider()['books'];
        $orderFilter = new OrderFilter();
        $results = $orderFilter($books, $sortKey);
        $lastCount = null;

        foreach ($results as $result)
        {
            $lastCount !== null && $this->assertGreaterThanOrEqual($lastCount, $result[$sortKey]);
            $lastCount = $result[$sortKey];
        }
    }

    #[DataProvider('keyProvider')]
    public function testOrderFilterOnFrontMatterNumericDesc(string $sortKey): void
    {
        $books = $this->bookCollectionProvider()['books'];
        $orderFilter = new OrderFilter();
        $results = $orderFilter($books, $sortKey, 'DESC');
        $lastCount = null;

        foreach ($results as $result)
        {
            $lastCount !== null && $this->assertLessThanOrEqual($lastCount, $result[$sortKey]);
            $lastCount = $result[$sortKey];
        }
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function keyProvider(): iterable
    {
        return [
            ['page_count'],
            ['publisher'],
        ];
    }

    public function testOrderFilterNonArray(): void
    {
        $myString = 'Hello World';
        $orderFilter = new OrderFilter();
        $results = $orderFilter($myString, 'some-key');

        $this->assertEquals($myString, $results);
    }
}
