<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\Server;

use allejo\stakx\Server\RouteMapper;
use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * @internal
 */
#[CoversNothing]
class RouteMapperTest extends PHPUnit_Stakx_TestCase
{
    public function testBaseUrlTreatsNullAsEmpty(): void
    {
        $mapper = new RouteMapper();

        $mapper->baseUrl = '/docs';
        $this->assertSame('/docs', $mapper->baseUrl);

        $mapper->baseUrl = null;
        $this->assertSame('', $mapper->baseUrl);
    }
}
