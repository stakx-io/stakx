<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\Templating\Twig;

use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * @internal
 */
#[CoversNothing]
class MarkupBlockTest extends PHPUnit_Stakx_TestCase
{
    public function testMarkdownBlockTagIsParsed(): void
    {
        $template = $this->getMockTemplateBridge()->createTemplate("{% markdown %}\n    # Hello World\n{% endmarkdown %}");

        $this->assertStringContainsString('<h1 id="hello-world">Hello World</h1>', $template->render());
    }
}
