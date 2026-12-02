<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\MarkupEngine;

use allejo\stakx\Document\ContentItem;
use allejo\stakx\Manager\AssetManager;
use allejo\stakx\Markup\Rst\RstCodeNodeRenderer;
use allejo\stakx\Markup\Rst\RstImageDirective;
use allejo\stakx\Markup\Rst\RstImageNodeRenderer;
use allejo\stakx\Service;
use phpDocumentor\FileSystem\FlySystemAdapter;
use phpDocumentor\Guides\Compiler\Compiler;
use phpDocumentor\Guides\Compiler\CompilerContext;
use phpDocumentor\Guides\DependencyInjection\GuidesExtension;
use phpDocumentor\Guides\NodeRenderers\Html\PreRenderers\CollectImagesPreNodeRenderer;
use phpDocumentor\Guides\NodeRenderers\NodeRenderer;
use phpDocumentor\Guides\Nodes\Node;
use phpDocumentor\Guides\Nodes\ProjectNode;
use phpDocumentor\Guides\Parser;
use phpDocumentor\Guides\RenderContext;
use phpDocumentor\Guides\RestructuredText\DependencyInjection\ReStructuredTextExtension;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * Renders reStructuredText with phpDocumentor's Guides.
 */
class RstEngine implements MarkupEngineInterface
{
    public const string OUTPUT_RENDERER = 'phpdoc.guides.output_node_renderer';

    /** Building the Guides container is costly, so it is shared by every engine in the process. */
    private static ?ContainerBuilder $guides = null;

    public function __construct(private readonly AssetManager $assetManager)
    {
    }

    public function parse(string $content, ?ContentItem $contentItem = null): string
    {
        $guides = self::guides();

        /** @var RstImageNodeRenderer $imageRenderer */
        $imageRenderer = $guides->get(RstImageNodeRenderer::class);
        $imageRenderer->setAssetManager($this->assetManager);
        $imageRenderer->setContentItem($contentItem);

        /** @var Parser $parser */
        $parser = $guides->get(Parser::class);
        $project = new ProjectNode();
        $origin = FlySystemAdapter::createForPath(Service::getWorkingDirectory());

        $parser->prepare($origin, '', 'index', $project);
        $document = $parser->parse($content)->withIsRoot(true);

        /** @var Compiler $compiler */
        $compiler = $guides->get(Compiler::class);
        [$document] = $compiler->run([$document], new CompilerContext($project));

        /** @var NodeRenderer<Node> $renderer */
        $renderer = $guides->get(self::OUTPUT_RENDERER);
        $context = RenderContext::forDocument($document, [$document], $origin, $origin, '', 'html', $project);

        // Render only the document's body rather than a full HTML page
        return implode('', array_map(
            static fn (Node $node): string => $renderer->render($node, $context),
            $document->getChildren()
        ));
    }

    public function getTemplateTag(): ?string
    {
        return 'rst';
    }

    public function getExtensions(): array
    {
        return [
            'rst',
        ];
    }

    private static function guides(): ContainerBuilder
    {
        if (self::$guides !== null)
        {
            return self::$guides;
        }

        $container = new ContainerBuilder();

        foreach ([new GuidesExtension(), new ReStructuredTextExtension()] as $extension)
        {
            $container->registerExtension($extension);
            $container->loadFromExtension($extension->getAlias());
        }

        $container->register(LoggerInterface::class, NullLogger::class);
        $container->register(EventDispatcherInterface::class, EventDispatcher::class);

        // stakx renderers take precedence over Guides' own templates
        $container->register(RstCodeNodeRenderer::class)->addTag('phpdoc.guides.noderenderer.html', ['priority' => 100]);
        $container->register(RstImageNodeRenderer::class)->setPublic(true)->addTag('phpdoc.guides.noderenderer.html', ['priority' => 100]);

        // Registered last so it replaces Guides' own image directive
        $container->register(RstImageDirective::class)->addTag('phpdoc.guides.directive', ['priority' => -100]);

        $container->addCompilerPass(new class implements CompilerPassInterface
        {
            public function process(ContainerBuilder $container): void
            {
                // Images are registered with stakx's AssetManager instead of being copied by Guides
                $container->getDefinition(CollectImagesPreNodeRenderer::class)->clearTag('phpdoc.guides.prerenderer');
            }
        }, PassConfig::TYPE_BEFORE_OPTIMIZATION, 100);

        $container->addCompilerPass(new class implements CompilerPassInterface
        {
            public function process(ContainerBuilder $container): void
            {
                $container->getDefinition(Parser::class)->setPublic(true);
                $container->getDefinition(Compiler::class)->setPublic(true);
                $container->getDefinition(RstEngine::OUTPUT_RENDERER)->setPublic(true);
            }
        }, PassConfig::TYPE_BEFORE_REMOVING);

        $container->compile(true);

        return self::$guides = $container;
    }
}
