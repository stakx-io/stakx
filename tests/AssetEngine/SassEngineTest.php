<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\AssetEngine;

use allejo\stakx\AssetEngine\AssetEngineManager;
use allejo\stakx\AssetEngine\Sass\SassEngine;
use allejo\stakx\Compilation\Configuration;
use allejo\stakx\Document\PageViewType;
use allejo\stakx\Event\CompilerPostRenderStaticPageView;
use allejo\stakx\Event\ConfigurationParseComplete;
use allejo\stakx\Event\PageManagerPostProcess;
use allejo\stakx\EventSubscriber\AssetEngineSubscriber;
use allejo\stakx\Filesystem\FilesystemLoader as fs;
use allejo\stakx\Manager\PageManager;
use allejo\stakx\Service;
use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;
use ScssPhp\ScssPhp\Compiler as SassCompiler;

/**
 * @internal
 */
#[CoversNothing]
class SassEngineTest extends PHPUnit_Stakx_TestCase
{
    private ?SassEngine $sassEngine = null;

    private ?AssetEngineManager $manager = null;

    private string $sass = <<<'SASS'
        // A comment
        $color: red;

        .text-#{$color} {
            color: $color;
        }
        SASS;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sassEngine = new SassEngine($this->getMockConfiguration());

        $this->manager = new AssetEngineManager();
        $this->manager->addAssetEngine($this->sassEngine);
    }

    #[DataProvider('provideSassOutputStyleFromConfigurationCases')]
    public function testSassOutputStyleFromConfiguration(string $outputFormat): void
    {
        $config = $this->mockConfigurationGenerator([
            'style' => $outputFormat,
        ]);

        $event = new ConfigurationParseComplete($config);
        $subscriber = new AssetEngineSubscriber($this->manager, $this->getMockLogger());
        $subscriber->processConfigurationSettings($event);

        $actualEngine = $this->manager->getEngineByExtension('scss');
        $expectedEngine = new SassCompiler();
        $expectedEngine->setOutputStyle(SassEngine::stringToFormatter($outputFormat));

        $this->assertNotEquals($expectedEngine, $actualEngine);
        $this->assertEquals($expectedEngine->compileString($this->sass)->getCss(), $actualEngine->parse($this->sass));
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function provideSassOutputStyleFromConfigurationCases(): iterable
    {
        return [
            ['nested'],
            ['expanded'],
            ['compact'],
            ['compressed'],
        ];
    }

    public function testSassDisabledSourceMap(): void
    {
        $config = $this->mockConfigurationGenerator([
            'sourcemap' => false,
        ]);

        $event = new ConfigurationParseComplete($config);
        $subscriber = new AssetEngineSubscriber($this->manager, $this->getMockLogger());
        $subscriber->processConfigurationSettings($event);

        $actualEngine = $this->manager->getEngineByExtension('scss');
        $contents = $actualEngine->parse($this->sass);

        $this->assertStringNotContainsString('/*# sourceMappingURL=data:application/json', $contents);
    }

    public function testSassInlineSourceMap(): void
    {
        $config = $this->mockConfigurationGenerator([
            'sourcemap' => 'inline',
        ]);

        $event = new ConfigurationParseComplete($config);
        $subscriber = new AssetEngineSubscriber($this->manager, $this->getMockLogger());
        $subscriber->processConfigurationSettings($event);

        $actualEngine = $this->manager->getEngineByExtension('scss');
        $contents = $actualEngine->parse($this->sass);

        $this->assertStringContainsString('/*# sourceMappingURL=data:application/json', $contents);
    }

    public function testSassExternalSourceMap(): void
    {
        Service::setWorkingDirectory($this->rootDir->url());
        vfsStream::create([
            '.stakx-cache' => [],
            '_sass' => [
                'styles.scss.twig' => $this->buildFrontMatterTemplate(['permalink' => '/styles.css'], $this->sass),
            ],
        ], $this->rootDir);

        $config = $this->mockConfigurationGenerator([
            'sourcemap' => true,
        ]);

        $sassEngine = new SassEngine($config);
        $this->manager->addAssetEngine($sassEngine);

        $pageManager = new PageManager(
            $config,
            $this->getMockCollectionManager(),
            $this->getMockDataManager(),
            $this->getMockAssetManager(),
            $this->getMockEventDistpatcher(),
            $this->getMockLogger()
        );

        $subscriber = new AssetEngineSubscriber($this->manager, $this->getMockLogger());

        $configEvent = new ConfigurationParseComplete($config);
        $subscriber->processConfigurationSettings($configEvent);

        $pageManagerEvent = new PageManagerPostProcess($pageManager);
        $subscriber->processAssetEnginePageView($pageManagerEvent);

        $pageViews = &$pageManager->getPageViews();

        // Dispatch the compiler event, which triggers the sourcemap to be written
        foreach ($pageViews[PageViewType::Static->value] as $pageView)
        {
            $compileEvent = new CompilerPostRenderStaticPageView($pageView, $this->sass);
            $subscriber->compileAssetEnginePageViews($compileEvent);
        }

        $expectedFiles = ['styles.css', 'styles.css.map'];
        $actualFileCount = 0;

        foreach ($pageViews[PageViewType::Static->value] as $pageView)
        {
            $filename = fs::getFileName($pageView->getTargetFile());

            if (in_array($filename, $expectedFiles))
            {
                ++$actualFileCount;
            }
        }

        $this->assertEquals(count($expectedFiles), $actualFileCount);
    }

    /**
     * @param array<mixed> $options
     */
    private function mockConfigurationGenerator(array $options): Configuration&Stub
    {
        $settings = [
            'scss' => $options,
        ];

        $config = $this->createStub(Configuration::class);
        $config
            ->method('getConfiguration')
            ->willReturn($settings)
        ;
        $config
            ->method('getTargetFolder')
            ->willReturn('_site')
        ;

        return $config;
    }
}
