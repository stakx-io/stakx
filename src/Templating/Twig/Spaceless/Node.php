<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig\Spaceless;

use Override;
use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\CaptureNode;

/**
 * @deprecated 0.3.0 To be removed in 0.4.0
 */
#[YieldReady]
class Node extends \Twig\Node\Node
{
    public function __construct(\Twig\Node\Node $body, int $lineno)
    {
        $capture = new CaptureNode($body, $lineno);
        $capture->setAttribute('raw', true);

        parent::__construct(['body' => $capture], [], $lineno);
    }

    #[Override]
    public function compile(Compiler $compiler): void
    {
        // Twig has deprecated its `spaceless` filter too, so don't rely on its implementation
        $compiler
            ->addDebugInfo($this)
            ->write('$content = ')
            ->subcompile($this->getNode('body'))
            ->raw(PHP_EOL)
            ->write($compiler->getEnvironment()->useYield() ? 'yield ' : 'echo ')
            ->raw('trim(preg_replace("/>\s+</", "><", $content));' . PHP_EOL)
        ;
    }
}
