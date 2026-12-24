<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\Templating\Twig;

use allejo\stakx\Templating\Twig\TwigStakxBridgeFactory;
use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use Psr\Log\AbstractLogger;
use Stringable;

/**
 * @internal
 */
#[CoversNothing]
class SpacelessTagTest extends PHPUnit_Stakx_TestCase
{
    public function testWhitespaceBetweenTagsIsRemoved(): void
    {
        $body = "\n<div>\n    <b> {{ name }}  &  co </b>\n\n    {%% %s %%} <i>1</i> <i>2</i> {%% %s %%}\n</div>\n";
        $tag = '{% spaceless %}' . sprintf($body, 'spaceless', 'endspaceless') . '{% endspaceless %} after';

        $this->assertSame(
            '<div><b> stakx  &  co </b><i>1</i><i>2</i></div> after',
            $this->getMockTemplateBridge()->createTemplate($tag)->render(['name' => 'stakx'])
        );
    }

    public function testDeprecationIsReportedOncePerTemplate(): void
    {
        $logger = new class extends AbstractLogger
        {
            /** @var string[] */
            public array $files = [];

            public function log(mixed $level, string|Stringable $message, array $context = []): void
            {
                $this->files[] = "{$level}: {$context['file']}";
            }
        };
        $bridge = TwigStakxBridgeFactory::createTwigEnvironment($this->getMockConfiguration(), $this->getMockTwigExtension(), $logger);

        // A unique body, since Twig only compiles a template once per process
        $body = uniqid() . '{% spaceless %}<a> </a>{% endspaceless %}{% spaceless %}<b> </b>{% endspaceless %}';
        $bridge->createTemplate($body, '_pages/one.html.twig');
        $bridge->createTemplate($body, '_pages/two.html.twig');
        $bridge->createTemplate(uniqid() . '{% apply upper %}a{% endapply %}', '_pages/three.html.twig');

        $this->assertSame(['warning: _pages/one.html.twig', 'warning: _pages/two.html.twig'], $logger->files);
    }
}
