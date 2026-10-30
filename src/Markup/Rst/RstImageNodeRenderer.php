<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Markup\Rst;

use allejo\stakx\Manager\AssetManager;
use allejo\stakx\Markup\AssetHandlerTrait;
use phpDocumentor\Guides\NodeRenderers\NodeRenderer;
use phpDocumentor\Guides\Nodes\ImageNode;
use phpDocumentor\Guides\Nodes\Node;
use phpDocumentor\Guides\RenderContext;

/**
 * Renders RST images and registers local images as assets of the ContentItem being rendered.
 *
 * @implements NodeRenderer<ImageNode>
 */
final class RstImageNodeRenderer implements NodeRenderer
{
    use AssetHandlerTrait;

    private const array ATTRIBUTE_OPTIONS = ['width', 'height', 'align', 'alt', 'title'];

    public function setAssetManager(AssetManager $assetManager): void
    {
        $this->assetManager = $assetManager;
    }

    public function supports(string $nodeFqcn): bool
    {
        return $nodeFqcn === ImageNode::class;
    }

    public function render(Node $node, RenderContext $renderContext): string
    {
        $url = (string)$node->getValue();

        if ($this->contentItem !== null)
        {
            $this->registerAsset($url);
        }

        $attributes = ['src' => $url];

        foreach (self::ATTRIBUTE_OPTIONS as $option)
        {
            if ($node->hasOption($option))
            {
                $attributes[$option] = (string)$node->getOption($option);
            }
        }

        if ($node->getClassesString() !== '')
        {
            $attributes['class'] = $node->getClassesString();
        }

        $html = '<img';

        foreach ($attributes as $name => $value)
        {
            $html .= sprintf(' %s="%s"', $name, htmlspecialchars($value));
        }

        $html .= ' />';

        $target = $node->getTarget();

        return $target === null ? $html : sprintf('<a href="%s">%s</a>', htmlspecialchars($target->getUrl()), $html);
    }
}
