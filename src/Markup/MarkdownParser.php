<?php

namespace allejo\stakx\Markup;

use allejo\stakx\Manager\AssetManager;
use allejo\stakx\RuntimeStatus;
use __;
use allejo\stakx\Service;
use Highlight\Highlighter;

class MarkdownParser extends \ParsedownExtra
{
    use AssetHandlerTrait;
    use SyntaxHighlighterTrait;

    public function __construct(AssetManager $assetManager)
    {
        parent::__construct();

        $this->assetManager = $assetManager;
        $this->highlighter = new Highlighter();
    }

    protected function blockHeader($Line)
    {
        $Block = parent::blockHeader($Line);

        if (isset($Block["element"]["handler"]["argument"]))
        {
            $Block["element"]["attributes"]["id"] = $this->slugifyHeader($Block);
        }

        return $Block;
    }

    protected function blockSetextHeader($Line, ?array $Block = null)
    {
        $Block = parent::blockSetextHeader($Line, $Block);

        if (isset($Block["element"]["handler"]["argument"]))
        {
            $Block["element"]["attributes"]["id"] = $this->slugifyHeader($Block);
        }

        return $Block;
    }

    protected function blockFencedCodeComplete($block)
    {
        // The class has a `language-` prefix, remove this to get the language
        $code = $block["element"]["element"] ?? [];

        if (isset($code["attributes"]["class"]) && Service::hasRunTimeFlag(RuntimeStatus::USING_HIGHLIGHTER))
        {
            $block["element"] = [
                "rawHtml" => $this->highlightCode($code["attributes"]["class"], $code["text"]),
                "allowRawHtmlInSafeMode" => true,
            ];

            return $block;
        }

        return parent::blockFencedCodeComplete($block);
    }

    protected function inlineImage($Excerpt)
    {
        $imageBlock = parent::inlineImage($Excerpt);

        if ($imageBlock !== null)
        {
            $imageSrc = trim($imageBlock['element']['attributes']['src']);

            $this->registerAsset($imageSrc);
        }

        return $imageBlock;
    }

    private function slugifyHeader($Block): string
    {
        return __::slug($Block["element"]["handler"]["argument"]);
    }
}
