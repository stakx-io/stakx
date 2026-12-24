<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Server;

use allejo\stakx\Compilation\Compiler;
use allejo\stakx\Filesystem\File;
use allejo\stakx\Manager\AssetManager;
use allejo\stakx\Service;
use Closure;
use Exception;
use Psr\Http\Message\ServerRequestInterface;
use React\Http\HttpServer;
use React\Http\Message\Response;
use Symfony\Component\Filesystem\Exception\FileNotFoundException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;

class WebServer
{
    /**
     * Return a 200 HTML Response.
     *
     * This is just a utility function available.
     */
    public static function return200(string $content, string $mimeType = 'text/html'): Response
    {
        return new Response(200, ['Content-Type' => $mimeType], $content);
    }

    /**
     * Return a 404 Response.
     *
     * This is just a utility function available.
     */
    public static function return404(): Response
    {
        return new Response(404, ['Content-Type' => 'text/plain'], '404: Page not found');
    }

    /**
     * Create a request handler for a website, as it currently exists on disk.
     *
     * @return Closure(ServerRequestInterface): Response
     */
    public static function createHandler(RouteMapper $routeMapper, Compiler $compiler, AssetManager $assetManager): Closure
    {
        $routes = Controller::create($routeMapper, $compiler);

        return static function (ServerRequestInterface $request) use ($routes, $compiler, $assetManager): Response {
            $httpMethod = $request->getMethod();
            $urlPath = Controller::normalizeUrl($request->getUri()->getPath());

            // We're a static website, we should never support anything other than GET requests
            if ($httpMethod !== 'GET')
            {
                return new Response(406, ['Content-Type' => 'text/plain'], 'Method not allowed');
            }

            $context = new RequestContext($urlPath);
            $matcher = new UrlMatcher($routes, $context);

            try
            {
                $parameters = $matcher->match($urlPath);

                if (isset($parameters['_controller']))
                {
                    $controller = $parameters['_controller'];

                    return $controller($request, ...array_values($parameters));
                }
            }
            catch (ResourceNotFoundException)
            {
                // If we have a "manual" asset, let's serve from it
                if (($file = $assetManager->getExplicitAsset(self::normalizePath($urlPath))) !== null)
                {
                    return self::makeResponse($file);
                }

                // Our AssetManager only populates its registry of assets when files are copied at build time. Because
                // the web server doesn't perform the full site compilation, our manager is not populated. For this
                // reason, we manually look through the filesystem and load from there.
                //
                // @TODO this should be fixed to make the AssetManager the authority on assets.
                if (($asset = self::searchAsset($urlPath)) !== null)
                {
                    return $asset;
                }
            }
            catch (Exception $e)
            {
                $response = ExceptionRenderer::render($e, $compiler);

                return new Response(500, ['Content-Type' => 'text/html'], $response);
            }

            return WebServer::return404();
        };
    }

    /**
     * Factory method for creating a React Server instance.
     *
     * @param Closure(ServerRequestInterface): Response $handler
     */
    public static function create(Closure $handler, ?LiveReload $liveReload = null): HttpServer
    {
        if ($liveReload === null)
        {
            return new HttpServer($handler);
        }

        return new HttpServer(static function (ServerRequestInterface $request) use ($handler, $liveReload): Response {
            if ($request->getUri()->getPath() === LiveReload::ENDPOINT)
            {
                return $liveReload->connect();
            }

            return $liveReload->inject($handler($request));
        });
    }

    /**
     * Search for a static asset for our DevServer to load.
     */
    private static function searchAsset(string $url, bool $continueNesting = true): ?Response
    {
        try
        {
            $file = new File(self::normalizePath($url));

            return self::makeResponse($file);
        }
        catch (FileNotFoundException)
        {
            if (!$continueNesting)
            {
                // This will evaluate to true if we've searched inside the themes folder and it still doesn't exist
                return null;
            }

            // If the asset doesn't exist within our project root, see if it exists in our theme folder
            $theme = Service::getOption('theme');
            $themeFile = "_themes/{$theme}/" . $url;

            return self::searchAsset($themeFile, false);
        }
    }

    /**
     * Given a URL, normalize it to how we maintain permalinks internally (without the preceding slash).
     */
    private static function normalizePath(string $url): string
    {
        return str_starts_with($url, '/') ? substr($url, 1) : $url;
    }

    /**
     * Given a File object, create a web server Response object for it.
     */
    private static function makeResponse(File $file): Response
    {
        $mime = MimeDetector::getMimeType($file->getExtension());

        return new Response(200, ['Content-Type' => $mime], $file->getContents());
    }
}
