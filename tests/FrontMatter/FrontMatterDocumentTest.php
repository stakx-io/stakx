<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\FrontMatter;

use allejo\stakx\Templating\Twig\TwigStakxBridge;
use allejo\stakx\Test\PHPUnit_Stakx_TestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Twig\Environment;

/**
 * @internal
 */
#[CoversNothing]
class FrontMatterDocumentTest extends PHPUnit_Stakx_TestCase
{
    #[DataProvider('provideHasTwigDependencyRegexCases')]
    public function testHasTwigDependencyRegex(string $twig, string $namespace, ?string $needle, bool $match): void
    {
        $bridge = new TwigStakxBridge($this->createStub(Environment::class));
        $deps = $bridge->getAssortmentDependencies($namespace, $twig);

        $this->assertEquals($match, in_array($needle, $deps) || (is_null($needle) && !empty($deps)));
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function provideHasTwigDependencyRegexCases(): iterable
    {
        return [
            [
                "{% for d in data['name'] %}",
                'data', 'name', true,
            ],
            [
                "{%- for d in data['name'] -%}",
                'data', 'name', true,
            ],
            [
                "{% for d in data['name'] -%}",
                'data', 'name', true,
            ],
            [
                "{%- for d in data['name'] %}",
                'data', 'name', true,
            ],
            [
                '{% for d in collections.name %}',
                'collections', 'name', true,
            ],
            [
                "{% for d in collections.name | order('date', 'DESC') %}",
                'collections', 'name', true,
            ],
            [
                '{% for d in collections["underscore_name"] %}',
                'collections', 'underscore_name', true,
            ],
            [
                "{% for d in collections.underscore_name | order('date', 'DESC') %}",
                'collections', 'underscore_name', true,
            ],
            [
                "{% for d in collections['underscore_name'] | order('date', 'DESC') %}",
                'collections', 'underscore_name', true,
            ],
            [
                "{% for d in collections.name|order('date', 'DESC') %}",
                'collections', 'name', true,
            ],
            [
                '{% for d in collections.name[1] %}',
                'collections', 'name', true,
            ],
            [
                '{% for d in collections.h3ll0 %}',
                'collections', 'h3ll0', true,
            ],
            [
                '{% for d in data.toc.title %}',
                'data', 'toc', true,
            ],
            [
                '{% for d in data %}',
                'data', null, true,
            ],
            [
                '{%for d in data%}',
                'data', null, true,
            ],
            [
                '{% if collections %}',
                'collections', null, true,
            ],
            [
                '{% set foo = collections %}',
                'collections', null, true,
            ],
            [
                '{{ data }}',
                'data', null, true,
            ],
            [
                '{{ data.name }}',
                'data', 'name', true,
            ],
            [
                "{{ data['name'] }}",
                'data', 'name', true,
            ],
            [
                '{{ data_world }}',
                'data', null, false,
            ],
            [
                '{% set foo = bar %}',
                'data', null, false,
            ],
            [
                '{% set data = for %}',
                'data', null, false,
            ],
            [
                '{% set rar = data[her] %}',
                'data', null, true,
            ],
        ];
    }

    #[DataProvider('provideHasImportDependencyRegexCases')]
    public function testHasImportDependencyRegex(string $twig, string $needle): void
    {
        $bridge = new TwigStakxBridge($this->createStub(Environment::class));
        $deps = $bridge->getTemplateImportDependencies($twig);

        $this->assertContains($needle, $deps);
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function provideHasImportDependencyRegexCases(): iterable
    {
        return [
            [
                "{% import 'forms.html' as forms %}",
                'forms.html',
            ],
            [
                '{% import "forms.html" as forms %}',
                'forms.html',
            ],
            [
                "{% from 'forms.html' import input as input_field, textarea %}",
                'forms.html',
            ],
            [
                '{% from "forms.html" import input as input_field, textarea %}',
                'forms.html',
            ],
            [
                "{% include '_includes/header.html.twig' %}",
                '_includes/header.html.twig',
            ],
            [
                '{% include "_includes/header.html.twig" %}',
                '_includes/header.html.twig',
            ],
            [
                '{% include "_includes/footer.html.twig" with { footer: [] } %}',
                '_includes/footer.html.twig',
            ],
        ];
    }
}
