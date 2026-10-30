<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig\MarkupBlock;

use allejo\stakx\Templating\Twig\TwigExtension;
use Override;
use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\CaptureNode;

/**
 * @author Gunnar Lium <gunnar@aptoma.com>
 * @author Joris Berthelot <joris@berthelot.tel>
 *
 * @see https://github.com/aptoma/twig-markdown/blob/master/src/Aptoma/Twig/Node/MarkdownNode.php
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
        $compiler
            ->addDebugInfo($this)
            ->write('$content = ')
            ->subcompile($this->getNode('body'))
            ->raw(PHP_EOL)
            ->write('preg_match("/^\s*/", $content, $matches);' . PHP_EOL)
            ->write('$lines = explode("\n", $content);' . PHP_EOL)
            ->write('$content = preg_replace(\'/^\' . $matches[0]. \'/\', "", $lines);' . PHP_EOL)
            ->write('$content = join("\n", $content);' . PHP_EOL)
            ->write($compiler->getEnvironment()->useYield() ? 'yield ' : 'echo ')
            ->raw(sprintf(
                '$this->env->getExtension(%s)->parseMarkup($content, %s);' . PHP_EOL,
                var_export(TwigExtension::class, true),
                var_export((string)$this->getNodeTag(), true)
            ))
        ;
    }
}
