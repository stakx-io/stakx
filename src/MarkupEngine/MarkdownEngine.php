<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\MarkupEngine;

use allejo\stakx\Document\ContentItem;
use allejo\stakx\Manager\AssetManager;
use allejo\stakx\Markup\MarkdownParser;

class MarkdownEngine implements MarkupEngineInterface
{
    private readonly MarkdownParser $parser;

    public function __construct(AssetManager $assetManager)
    {
        $this->parser = new MarkdownParser($assetManager);
    }

    public function parse(string $content, ?ContentItem $contentItem = null): string
    {
        $this->parser->setContentItem($contentItem);

        return $this->parser->parse($content);
    }

    public function getTemplateTag(): ?string
    {
        return 'markdown';
    }

    public function getExtensions(): array
    {
        return [
            'md',
            'mdown',
            'markdown',
        ];
    }
}
