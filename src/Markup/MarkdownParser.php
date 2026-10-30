<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Markup;

use __;
use allejo\stakx\Manager\AssetManager;
use allejo\stakx\RuntimeStatus;
use allejo\stakx\Service;
use Highlight\Highlighter;
use Override;
use ParsedownExtra;

class MarkdownParser extends ParsedownExtra
{
    use AssetHandlerTrait;
    use SyntaxHighlighterTrait;

    public function __construct(AssetManager $assetManager)
    {
        parent::__construct();

        $this->assetManager = $assetManager;
        $this->highlighter = new Highlighter();
    }

    /**
     * @param array<string, mixed> $Line
     *
     * @return null|array<string, mixed>
     */
    #[Override]
    protected function blockHeader(mixed $Line): ?array
    {
        $Block = parent::blockHeader($Line);

        if (isset($Block['element']['handler']['argument']))
        {
            $Block['element']['attributes']['id'] = $this->slugifyHeader($Block);
        }

        return $Block;
    }

    /**
     * @param array<string, mixed>      $Line
     * @param null|array<string, mixed> $Block
     *
     * @return null|array<string, mixed>
     */
    #[Override]
    protected function blockSetextHeader(mixed $Line, ?array $Block = null): ?array
    {
        $Block = parent::blockSetextHeader($Line, $Block);

        if (isset($Block['element']['handler']['argument']))
        {
            $Block['element']['attributes']['id'] = $this->slugifyHeader($Block);
        }

        return $Block;
    }

    /**
     * @param array<string, mixed> $block
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function blockFencedCodeComplete(mixed $block): array
    {
        // The class has a `language-` prefix, remove this to get the language
        $code = $block['element']['element'] ?? [];

        if (isset($code['attributes']['class']) && Service::hasRunTimeFlag(RuntimeStatus::USING_HIGHLIGHTER))
        {
            $block['element'] = [
                'rawHtml' => $this->highlightCode($code['attributes']['class'], $code['text']),
                'allowRawHtmlInSafeMode' => true,
            ];

            return $block;
        }

        return parent::blockFencedCodeComplete($block);
    }

    /**
     * @param array<string, mixed> $Excerpt
     *
     * @return null|array<string, mixed>
     */
    #[Override]
    protected function inlineImage(mixed $Excerpt): ?array
    {
        $imageBlock = parent::inlineImage($Excerpt);

        if ($imageBlock !== null)
        {
            $imageSrc = trim($imageBlock['element']['attributes']['src']);

            $this->registerAsset($imageSrc);
        }

        return $imageBlock;
    }

    /**
     * @param array<string, mixed> $Block
     */
    private function slugifyHeader(array $Block): string
    {
        return __::slug($Block['element']['handler']['argument']);
    }
}
