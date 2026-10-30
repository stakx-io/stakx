<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Markup;

use Doctrine\RST\Directives\Directive;
use Doctrine\RST\Nodes\CodeNode;
use Doctrine\RST\Nodes\Node;
use Doctrine\RST\Parser;
use Highlight\Highlighter;
use Override;

class RstSyntaxBlock extends Directive
{
    use SyntaxHighlighterTrait;

    public function __construct()
    {
        $this->highlighter = new Highlighter();
    }

    #[Override]
    public function getName(): string
    {
        return 'code-block';
    }

    #[Override]
    public function process(
        Parser $parser,
        ?Node $node,
        string $variable,
        string $data,
        array $options
    ): void {
        // wantCode() guarantees code blocks are given to us as CodeNodes
        if (!$node instanceof CodeNode)
        {
            return;
        }

        $node->setLanguage(trim($data));
        $node->setOptions($options);

        if ($variable !== '')
        {
            $environment = $parser->getEnvironment();
            $environment->setVariable($variable, $node);
        }
        else
        {
            $document = $parser->getDocument();
            $document->addNode($node);
        }

        $nodeOutput = $this->highlightCode((string)$node->getLanguage(), $node->getValue());

        $node->setRaw(true);
        $node->setValue($nodeOutput);
    }

    #[Override]
    public function wantCode(): bool
    {
        return true;
    }
}
