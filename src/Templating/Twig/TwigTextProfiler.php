<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig;

use Override;
use Twig\Profiler\Dumper\BaseDumper;
use Twig\Profiler\Profile;

class TwigTextProfiler extends BaseDumper
{
    /** @var array<string, string> */
    private array $templateMappings = [];

    /**
     * @param array<string, string> $templateMappings
     */
    public function setTemplateMappings(array $templateMappings): void
    {
        $this->templateMappings = $templateMappings;
    }

    /**
     * @param string $prefix
     */
    #[Override]
    protected function formatTemplate(Profile $profile, mixed $prefix): string
    {
        return sprintf('%s└ %s', $prefix, $this->getMappedTemplateName($profile));
    }

    /**
     * @param string $prefix
     */
    #[Override]
    protected function formatNonTemplate(Profile $profile, mixed $prefix): string
    {
        return sprintf('%s└ %s::%s(%s)', $prefix, $this->getMappedTemplateName($profile), $profile->getType(), $profile->getName());
    }

    /**
     * @param float $percent
     */
    #[Override]
    protected function formatTime(Profile $profile, mixed $percent): string
    {
        return sprintf('%.2fms/%.0f%%', $profile->getDuration() * 1000, $percent);
    }

    private function getMappedTemplateName(Profile $profile): string
    {
        $name = $profile->getTemplate();

        return $this->templateMappings[$name] ?? $profile->getTemplate();
    }
}
