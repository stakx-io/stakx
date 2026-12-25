<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig\Spaceless;

use Psr\Log\LoggerInterface;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

/**
 * Support for the `{% spaceless %}` tag, which was removed in Twig 3.
 *
 * @deprecated 0.3.0 To be removed in 0.4.0
 */
class TokenParser extends AbstractTokenParser
{
    /** @var array<string, true> The templates that a warning has already been given for */
    private array $warned = [];

    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function parse(Token $token): Node
    {
        $stream = $this->parser->getStream();
        $this->warn($stream->getSourceContext()->getName());

        $stream->expect(Token::BLOCK_END_TYPE);
        $body = $this->parser->subparse($this->decideEndTag(...), true);
        $stream->expect(Token::BLOCK_END_TYPE);

        return new Node($body, $token->getLine());
    }

    public function decideEndTag(Token $token): bool
    {
        return $token->test('endspaceless');
    }

    public function getTag(): string
    {
        return 'spaceless';
    }

    private function warn(string $template): void
    {
        // Twig adds a suffix to the name of templates that are created from strings, i.e. the body of a document
        $template = preg_replace('/ \(string template \w+\)$/', '', $template) ?? $template;

        if (isset($this->warned[$template]))
        {
            return;
        }

        $this->warned[$template] = true;
        $this->logger->warning('{file}: the {% spaceless %} tag is deprecated and will be removed in stakx 0.4.0, use {% apply spaceless %}...{% endapply %} instead.', [
            'file' => $template,
        ]);
    }
}
