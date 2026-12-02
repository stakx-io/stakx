<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Markup\Rst;

use allejo\stakx\Markup\SyntaxHighlighterTrait;
use allejo\stakx\RuntimeStatus;
use allejo\stakx\Service;
use Highlight\Highlighter;
use phpDocumentor\Guides\NodeRenderers\NodeRenderer;
use phpDocumentor\Guides\Nodes\CodeNode;
use phpDocumentor\Guides\Nodes\Node;
use phpDocumentor\Guides\RenderContext;

/**
 * Renders RST code blocks through stakx's syntax highlighter.
 *
 * @implements NodeRenderer<CodeNode>
 */
final class RstCodeNodeRenderer implements NodeRenderer
{
    use SyntaxHighlighterTrait;

    public function __construct()
    {
        $this->highlighter = new Highlighter();
    }

    public function supports(string $nodeFqcn): bool
    {
        return $nodeFqcn === CodeNode::class;
    }

    public function render(Node $node, RenderContext $renderContext): string
    {
        $code = (string)$node->getValue();
        $language = (string)$node->getLanguage();

        if ($language !== '' && Service::hasRunTimeFlag(RuntimeStatus::USING_HIGHLIGHTER))
        {
            return $this->highlightCode($language, $code);
        }

        $class = $language === '' ? '' : sprintf(' class="language-%s"', htmlspecialchars($language));

        return sprintf('<pre><code%s>%s</code></pre>', $class, htmlspecialchars($code));
    }
}
