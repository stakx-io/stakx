<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\MarkupEngine;

use allejo\stakx\Document\ContentItem;
use allejo\stakx\MarkupEngine\RstEngine;
use allejo\stakx\Service;
use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * @internal
 */
#[CoversNothing]
class RstEngineTest extends PHPUnit_Stakx_TestCase
{
    public function testSectionsParagraphsAndLinks(): void
    {
        $html = $this->engine()->parse("Hello World\n===========\n\nSome *text* with a `link <https://example.com>`_.\n");

        $this->assertStringContainsString('<h1>Hello World</h1>', $html);
        $this->assertStringContainsString('<p>Some <em>text</em> with a <a href="https://example.com">link</a>.</p>', $html);
        $this->assertStringNotContainsString('<html', $html);
    }

    public function testCodeBlockIsHighlighted(): void
    {
        $html = $this->engine()->parse(".. code-block:: php\n\n   <?php echo 1;\n");

        $this->assertStringContainsString('<code class="hljs language-php">', $html);
        $this->assertStringContainsString('<span class="hljs-keyword">echo</span>', $html);
    }

    public function testImageKeepsRelativePathAndOptions(): void
    {
        $html = $this->engine()->parse(".. image:: photo.jpg\n    :alt: A photo\n    :target: https://example.com/full.jpg\n");

        $this->assertStringContainsString('<a href="https://example.com/full.jpg"><img src="photo.jpg" alt="A photo" /></a>', $html);
    }

    public function testImageIsRegisteredAsContentItemAsset(): void
    {
        Service::setWorkingDirectory($this->rootDir->url());
        $this->createVirtualFile('photo.jpg', 'not really a jpeg');

        $contentItem = $this->createFrontMatterDocumentOfType(ContentItem::class, 'post.rst', ['permalink' => '/blog/post/']);
        $contentItem->evaluateFrontMatter();

        $assetManager = $this->getMockAssetManager();
        new RstEngine($assetManager)->parse(".. image:: photo.jpg\n", $contentItem);

        $this->assertNotNull($assetManager->getExplicitAsset('blog/post/photo.jpg'));
    }

    private function engine(): RstEngine
    {
        return new RstEngine($this->getMockAssetManager());
    }
}
