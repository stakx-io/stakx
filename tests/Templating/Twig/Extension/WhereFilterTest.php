<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\Templating\Twig\Extension;

use __;
use allejo\stakx\Document\ContentItem;
use allejo\stakx\RuntimeStatus;
use allejo\stakx\Service;
use allejo\stakx\Templating\Twig\Extension\WhereFilter;
use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Twig\Error\SyntaxError;
use Twig\TwigFilter;

/**
 * @internal
 */
#[CoversNothing]
class WhereFilterTest extends PHPUnit_Stakx_TestCase
{
    /** @var array<array<string, mixed>> */
    private array $dataset = [];

    protected function setUp(): void
    {
        parent::setUp();

        Service::setRuntimeFlag(RuntimeStatus::USING_DRAFTS);

        $this->dataset = [
            [
                'name' => 'One Five',
                'slug' => 'chimpanzee',
                'cost' => 20,
                'tags' => ['fun', 'monkey', 'banana'],
                'author' => [
                    'fname' => 'John',
                    'lname' => 'Doe',
                ],
            ],
            [
                'name' => 'Two One',
                'slug' => 'meeting',
                'cost' => 40,
                'tags' => ['fun', 'purple', 'red', 'Bacon'],
            ],
            [
                'name' => 'Three Two',
                'slug' => 'dynasty',
                'cost' => 20,
                'tags' => ['monkey', 'animal', 'zoo'],
                'author' => [
                    'fname' => 'Joseph',
                    'lname' => 'Alan',
                ],
            ],
            [
                'name' => 'Four One',
                'slug' => 'chocolate',
                'cost' => 50,
                'tags' => ['fruit', 'port', 'computer'],
                'author' => [
                    'fname' => 'John',
                    'lname' => 'Doe',
                ],
            ],
            [
                'name' => 'Five Five',
                'slug' => 'bananas',
                'cost' => 10,
                'tags' => ['vegetable', 'purple', 'red', 'Bacon'],
                'author' => [
                    'fname' => 'Jane',
                    'lname' => 'Doe',
                ],
            ],
            [
                'name' => 'Six Three',
                'slug' => 'fantasy',
                'cost' => 50,
                'tags' => ['fruit', 'orange', 'purple'],
                'author' => [
                    'fname' => 'John',
                    'lname' => 'Doe',
                ],
            ],
        ];
    }

    /**
     * @param string $fxn        The assertion function to test
     * @param string $key        The array key we'll be checking
     * @param string $comparison The comparison we'll be using
     */
    #[DataProvider('provideWhereFilterCases')]
    public function testWhereFilter(string $fxn, string $key, string $comparison, int|string $value): void
    {
        $whereFilter = new WhereFilter();
        $filtered = $whereFilter($this->dataset, $key, $comparison, $value);
        $this->assertContainsOnlyArray($filtered);

        foreach ($filtered as $item)
        {
            $this->{$fxn}($value, __::get($item, $key));
        }
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function provideWhereFilterCases(): iterable
    {
        return [
            ['assertEquals', 'cost', '==', 50],
            ['assertEquals', 'cost', '==', 20],
            ['assertEquals', 'slug', '==', 'meeting'],
            ['assertEquals', 'author.fname', '==', 'John'],
            ['assertEquals', 'author.lname', '==', 'Doe'],

            // Weakly typed comparisons should fail
            ['assertNotEquals', 'cost', '==', '50'],
            ['assertNotEquals', 'cost', '==', '20'],
            ['assertNotEquals', 'cost', '!=', 10],
            ['assertNotEquals', 'cost', '!=', 20],
            ['assertNotEquals', 'slug', '!=', 'meeting'],
            ['assertGreaterThan', 'cost', '>', 20],
            ['assertGreaterThan', 'cost', '>', 50],
            ['assertGreaterThanOrEqual', 'cost', '>=', 40],
            ['assertGreaterThanOrEqual', 'cost', '>=', 50],
            ['assertLessThan', 'cost', '<', 40],
            ['assertLessThan', 'cost', '<', 10],
            ['assertLessThanOrEqual', 'cost', '<=', 50],
            ['assertLessThanOrEqual', 'cost', '<=', 30],
            ['assertContains', 'tags', '~=', 'purple'],
            ['assertStringContainsString', 'name', '~=', 'One'],
        ];
    }

    public function testInvalidFilterEmptyResult(): void
    {
        $this->expectException(SyntaxError::class);

        $whereFilter = new WhereFilter();
        $whereFilter($this->dataset, 'name', 'non-existent-comparison', 'the_map');
    }

    public function testInvalidKeyEmptyResult(): void
    {
        $whereFilter = new WhereFilter();
        $filtered = $whereFilter($this->dataset, 'non-existent-key', '==', 'the_map');

        $this->assertEmpty($filtered);
    }

    public function testGetTwigSimpleFilter(): void
    {
        $twigSimpleFilter = WhereFilter::get();

        $this->assertInstanceOf(TwigFilter::class, $twigSimpleFilter);
    }

    public function testWhereFilterAgainstContentItem(): void
    {
        $elements = [
            $this->createFrontMatterDocumentOfType(ContentItem::class, null, [
                'aggregate' => 'toast',
                'category' => 'warm',
            ]),
            $this->createFrontMatterDocumentOfType(ContentItem::class, null, [
                'aggregate' => 'bacon',
                'category' => 'warm',
            ]),
            $this->createFrontMatterDocumentOfType(ContentItem::class, null, [
                'aggregate' => 'pancake',
                'category' => 'cold',
            ]),
        ];

        foreach ($elements as $element)
        {
            $element->evaluateFrontMatter();
        }

        $whereFilter = new WhereFilter();
        $filteredAggregate = $whereFilter($elements, 'aggregate', '==', 'toast');
        $filteredCategory = $whereFilter($elements, 'category', '==', 'warm');

        $this->assertCount(1, $filteredAggregate);
        $this->assertCount(2, $filteredCategory);
    }

    /**
     * @param string $fm         The front matter key we'll be checking
     * @param string $comparison The comparison we'll be using
     * @param int    $count      The amount of entries we're expecting to match this rule
     */
    #[DataProvider('provideWhereFilterContentItemAssertCountCases')]
    public function testWhereFilterContentItemAssertCount(string $fm, string $comparison, bool|float|int|string|null $value, int $count): void
    {
        $collections = $this->bookCollectionProvider(true);
        $books = $collections['books'];
        $filter = new WhereFilter();

        $trueResults = $filter($books, $fm, $comparison, $value);
        $this->assertCount($count, $trueResults);
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function provideWhereFilterContentItemAssertCountCases(): iterable
    {
        return [
            ['completed', '==', true, 3],
            ['completed', '==', false, 2],
            ['completed', '==', null, 1],
            ['completed', '!=', false, 4],
            ['completed', '~=', false, 0],
            ['page_count', '>=', 200, 2],
            ['page_count', '~=', 200, 0],
            ['shipping_weight', '>', 6, 3],
            ['shipping_weight', '>=', 12.6, 2],
            ['shipping_weight', '<', 12.6, 3],
            ['shipping_weight', '<=', 12.6, 5],
            ['publisher', '~=', 'Candle', 3],
            ['publisher', '~=', 'candle', 0],
            ['publisher', '~=', 'R', 2],
            ['publisher', '_=', 'candle', 3],
            ['publisher', '_=', 'r', 2],
            ['animals', '_=', 'Dog', 2],
            ['publisher', '/=', '/.wick.?/', 3],
        ];
    }
}
