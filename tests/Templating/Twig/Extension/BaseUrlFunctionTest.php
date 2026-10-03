<?php

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\Templating\Twig\Extension;

use allejo\stakx\Document\FrontMatterDocument;
use allejo\stakx\Document\StaticPageView;
use allejo\stakx\Filesystem\File;
use allejo\stakx\Filesystem\FilesystemLoader as fs;
use allejo\stakx\MarkupEngine\MarkupEngineManager;
use allejo\stakx\Templating\Twig\Extension\BaseUrlFunction;
use allejo\stakx\Templating\Twig\TwigExtension;
use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use PHPUnit\Framework\Stub\Stub;

class BaseUrlFunctionTest extends PHPUnit_Stakx_TestCase
{
    /** @var \Twig\Environment */
    private \Twig\Environment $twig_env;

    protected function setUp(): void
    {
        parent::setUp();

        $extension = new TwigExtension($this->createStub(MarkupEngineManager::class));
        $extension->addFilters([new BaseUrlFunction()]);

        $loader = new \Twig\Loader\FilesystemLoader();
        $this->twig_env = new \Twig\Environment($loader);
        $this->twig_env->addExtension($extension);
    }

    public static function dataProvider(): array
    {
        return [
            ['/toast/link.html', '/toast/', 'link.html'],
            ['/toast/link.html', '/toast', '/link.html'],
            ['/toast/link.html', '/toast/', '//link.html'],
            ['/toast/link.html', '/toast//', '/link.html'],
            ['/toast/link.html', 'toast', '/link.html'],
            ['/toast/link.html', 'toast/', 'link.html'],
            ['/toast/butter/', 'toast/', 'butter/'],
            ['/toast/butter/', '//toast/', '//butter///'],
            ['/toast/', 'toast', null],
            ['/toast/bacon/', 'toast', [
                'permalink' => 'bacon/',
            ]],
            ['/toast/bacon', 'toast', [
                'permalink' => 'bacon',
            ]],
            ['/toast/', 'toast', [
                'some-key' => 'bacon/',
            ]],
            ['/toast/static/', 'toast', (
                new StaticPageView(new File(
                    fs::appendPath(self::getTestRoot(), 'assets', 'PageViews', 'static.html.twig')
                ))
            )],
        ];
    }

    /**
     *
     * @param $expected
     * @param $base
     * @param $assetPath
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProvider')]
    public function testBaseUrlFunction(string $expected, string $base, string|\allejo\stakx\Document\StaticPageView|array|null $assetPath): void
    {
        if ($assetPath instanceof FrontMatterDocument)
        {
            $assetPath->evaluateFrontMatter();
        }

        $this->twig_env->addGlobal('site', [
            'baseurl' => $base,
        ]);

        $filter = new BaseUrlFunction();
        $url = $filter($this->twig_env, $assetPath);

        $this->assertEquals($expected, $url);
    }

    public function testUrlFilterAsAbsolute(): void
    {
        $this->twig_env->addGlobal('site', [
            'url' => 'http://domain.com/',
        ]);

        $filter = new BaseUrlFunction();
        $url = $filter($this->twig_env, '/path/', true);

        $this->assertEquals('http://domain.com/path/', $url);
    }

    public function testUrlFilterAsAbsoluteWithBaseUrl(): void
    {
        $this->twig_env->addGlobal('site', [
            'url' => 'http://domain.com/',
            'baseurl' => '/blog',
        ]);

        $filter = new BaseUrlFunction();
        $url = $filter($this->twig_env, '/path/', true);

        $this->assertEquals('http://domain.com/blog/path/', $url);
    }

    public function testUrlFilterAsRelativeWithBaseUrl(): void
    {
        $this->twig_env->addGlobal('site', [
            'url' => 'http://domain.com/',
            'baseurl' => '/blog',
        ]);

        $filter = new BaseUrlFunction();
        $url = $filter($this->twig_env, '/path/');

        $this->assertEquals('/blog/path/', $url);
    }

    public function testUrlFilterAsRelativeWithNoBaseUrl(): void
    {
        $this->twig_env->addGlobal('site', [
            'url' => 'http://domain.com/',
        ]);

        $filter = new BaseUrlFunction();
        $url = $filter($this->twig_env, '/path/');

        $this->assertEquals('/path/', $url);
    }

    public function testUrlFilterAsAbsoluteWithoutUrl(): void
    {
        $this->twig_env->addGlobal('site', []);

        $filter = new BaseUrlFunction();
        $url = $filter($this->twig_env, '/hello/');

        $this->assertEquals('/hello/', $url);
    }

    public static function dataProviderExternalURLs(): array
    {
        return [
            ['https://google.com'],
            ['http://wololo.com'],
            ['ftp://192.180.0.1'],
            ['irc://freenode.net#stakx'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderExternalURLs')]
    public function testUrlFilterWithExternalUrl(string $url): void
    {
        $filter = new BaseUrlFunction();
        $result = $filter($this->twig_env, $url);

        $this->assertEquals($result, $url);
    }
}
