<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Server;

use allejo\stakx\Document\BasePageView;
use allejo\stakx\Document\PageViewType;
use allejo\stakx\FrontMatter\FrontMatterParser;

class RouteMapper
{
    /** @var array<string, string> */
    private array $redirects = [];

    private string $baseUrl = '';

    /** @var array<string, BasePageView> */
    private array $mapping = [];

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function setBaseUrl(?string $baseUrl): void
    {
        $this->baseUrl = $baseUrl ?? '';
    }

    /**
     * Register a PageView to this router.
     */
    public function registerPageView(BasePageView $pageView): void
    {
        if ($pageView->getType() === PageViewType::Static)
        {
            $this->mapping[$pageView->getPermalink()] = $pageView;

            foreach ($pageView->getRedirects() as $redirect)
            {
                $this->redirects[$redirect] = $pageView->getPermalink();
            }

            return;
        }

        $permalinkFM = $pageView->getRawFrontMatter()['permalink'] ?? null;
        $permalink = is_array($permalinkFM) ? $permalinkFM[0] : (string)$permalinkFM;
        $permalink = preg_replace(FrontMatterParser::VARIABLE_DEF, '{$1}', $permalink) ?? $permalink;

        if ($pageView->getType() === PageViewType::Repeater)
        {
            $permalink = preg_replace(FrontMatterParser::ARRAY_DEF, '{$1}', $permalink) ?? $permalink;

            // Replace `.` in complex FM variables because they don't work in routes
            $permalink = str_replace('.', '_', $permalink);
        }

        $this->mapping[$permalink] = $pageView;
    }

    /**
     * Get the PageView used for a specified route.
     */
    public function getRoute(string $route): ?BasePageView
    {
        return $this->mapping[$route] ?? null;
    }

    /**
     * Retrieve all of the URL routes registered.
     *
     * @return string[]
     */
    public function getRoutes(): array
    {
        return array_keys($this->mapping);
    }

    /**
     * @return array<string, BasePageView>
     */
    public function &getRouteMapping(): array
    {
        ksort($this->mapping);

        return $this->mapping;
    }

    /**
     * @return array<string, string>
     */
    public function &getRedirectMapping(): array
    {
        ksort($this->redirects);

        return $this->redirects;
    }

    /**
     * @return string[]
     */
    public static function extractUrlParameters(string $permalink): array
    {
        $matches = [];

        preg_match_all(FrontMatterParser::ANY_VARIABLE, $permalink, $matches);

        return $matches[1];
    }
}
