<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Markup\Rst;

use Override;
use phpDocumentor\Guides\Compiler\CompilerContextInterface;
use phpDocumentor\Guides\Nodes\ImageNode;
use phpDocumentor\Guides\Nodes\Inline\HyperLinkNode;
use phpDocumentor\Guides\Nodes\Node;
use phpDocumentor\Guides\RestructuredText\Directives\Attributes\Directive;
use phpDocumentor\Guides\RestructuredText\Directives\Attributes\Option;
use phpDocumentor\Guides\RestructuredText\Directives\BaseDirective;
use phpDocumentor\Guides\RestructuredText\Nodes\DirectiveNode;

/**
 * Replaces Guides' image directive, which turns relative paths into absolute ones; stakx keeps images next to the
 * ContentItem that uses them, so relative paths must stay as written.
 */
#[Option(name: 'width', description: 'Width of the image in pixels')]
#[Option(name: 'height', description: 'Height of the image in pixels')]
#[Option(name: 'alt', description: 'Alternative text for the image')]
#[Option(name: 'title', description: 'Title of the image')]
#[Option(name: 'target', description: 'Target for the image, e.g. a link to the image')]
#[Option(name: 'class', description: 'CSS class to apply to the image')]
#[Option(name: 'align', description: 'Alignment of the image, e.g. left, right, center')]
#[Directive(name: 'image')]
final class RstImageDirective extends BaseDirective
{
    #[Override]
    public function createNode(DirectiveNode $directiveNode, CompilerContextInterface $compilerContext): Node
    {
        $directive = $directiveNode->getDirective();
        $node = new ImageNode($directive->getData());

        if ($directive->hasOption('target'))
        {
            $node->setTarget(new HyperLinkNode([], $directive->getOptionString('target')));
        }

        return $node;
    }
}
