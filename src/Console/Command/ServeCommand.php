<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Console\Command;

use allejo\stakx\Compilation\Configuration;
use allejo\stakx\Compilation\Website;
use allejo\stakx\Exception\FileAwareException;
use allejo\stakx\Filesystem\File;
use allejo\stakx\Manager\AssetManager;
use allejo\stakx\RuntimeStatus;
use allejo\stakx\Server\ExceptionRenderer;
use allejo\stakx\Server\LiveReload;
use allejo\stakx\Server\RouteMapper;
use allejo\stakx\Server\WebServer;
use allejo\stakx\Service;
use allejo\stakx\Utilities\StrUtils;
use Closure;
use Exception;
use Override;
use Psr\Http\Message\ServerRequestInterface;
use React\EventLoop\Loop;
use React\Http\Message\Response;
use React\Socket\SocketServer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Container;
use Throwable;

#[AsCommand(name: 'serve', description: 'Start a web server serving the stakx website')]
class ServeCommand extends BuildCommand
{
    #[Override]
    protected function configure(): void
    {
        parent::configure();

        $this->addOption('port', 'p', InputOption::VALUE_REQUIRED, 'The port the local development server will be listening on', 8000);
        $this->addOption('bind', null, InputOption::VALUE_REQUIRED, 'The IP the local development server will bind to', '0.0.0.0');
        $this->addOption('no-livereload', null, InputOption::VALUE_NONE, 'Disable reloading the browser when a file changes');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->handleDeprecations($input, $output);
        $this->setRunTimeOptions($input);

        Service::setRuntimeFlag(RuntimeStatus::IN_SERVE_MODE);

        try
        {
            $output->writeln('The `serve` option is still an experimental feature and has a few known bugs.');

            $confFilePath = $this->enterSiteRoot($input);

            // The application holds on to its own container for as long as the server runs, so the website is never
            // loaded into that one; otherwise, its memory could not be freed once the website is replaced.
            $container = $this->createFreshContainer($confFilePath, $output);

            /** @var Configuration $configuration */
            $configuration = $container->get(Configuration::class);

            // Take the first snapshot before the website is read, so edits made while it's loading are noticed
            $target = rtrim($configuration->getTargetFolder(), '/');
            $liveReload = new LiveReload(Service::getWorkingDirectory(), [basename($target), 'vendor', 'node_modules']);

            /** @var Website $website */
            $website = $container->get(Website::class);
            $handler = $this->createHandler($container);
            unset($container, $configuration);

            $socket = new SocketServer($input->getOption('bind') . ':' . $input->getOption('port'));

            $liveReload->watch(function () use (&$handler, &$website, $confFilePath, $output): void {
                try
                {
                    $container = $this->createFreshContainer($confFilePath, $output);
                    $handler = $this->createHandler($container);
                    $website = $container->get(Website::class);
                }
                catch (Throwable $e)
                {
                    $output->writeln(sprintf('Your website failed to reload with the following error: %s', $e->getMessage()));

                    // Show the error on every page until the next change; the last working website renders it
                    $error = ExceptionRenderer::render($e, $website->compiler);
                    $handler = static fn (): Response => new Response(500, ['Content-Type' => 'text/html'], $error);
                }

                // The replaced website is full of circular references
                gc_collect_cycles();
            });

            $server = WebServer::create(
                static function (ServerRequestInterface $request) use (&$handler): Response { return $handler($request); },
                $input->getOption('no-livereload') ? null : $liveReload
            );
            $server->listen($socket);

            $output->writeln('Listening on ' . str_replace('tcp:', 'http:', $socket->getAddress()));

            Loop::run();
        }
        catch (FileAwareException $e)
        {
            $output->writeln(StrUtils::interpolate(
                "Your website failed to build with the following error in file '{file}'{line}: {message}",
                [
                    'file' => $e->getPath(),
                    'line' => (($l = $e->getLineNumber()) >= 0) ? ' on line ' . $l : '',
                    'message' => $e->getMessage(),
                ]
            ));
        }
        catch (Exception $e)
        {
            $output->writeln(sprintf(
                'Your website failed to build with the following error: %s',
                $e->getMessage()
            ));
        }

        return Command::SUCCESS;
    }

    /**
     * Create a request handler for the website held by a container.
     *
     * @return Closure(ServerRequestInterface): Response
     */
    private function createHandler(Container $container): Closure
    {
        /** @var Website $website */
        $website = $container->get(Website::class);

        /** @var AssetManager $assetManager */
        $assetManager = $container->get(AssetManager::class);

        /** @var RouteMapper $router */
        $router = $container->get(RouteMapper::class);
        $router->baseUrl = $website->configuration->getBaseUrl();

        return WebServer::createHandler($router, $website->compiler, $assetManager);
    }

    /**
     * Create a new container with the configuration read from disk again.
     *
     * Documents, managers, and the compiler all cache what they've read, so a changed file is picked up by replacing
     * all of them together instead of refreshing each cache.
     */
    private function createFreshContainer(string $confFilePath, OutputInterface $output): Container
    {
        // These are only ever turned on by a website, so they would outlive being disabled in the configuration
        Service::removeRuntimeFlag(RuntimeStatus::USING_HIGHLIGHTER | RuntimeStatus::USING_LINE_NUMBERS);

        $containerClass = $this->getContainer()::class;
        $container = new $containerClass();
        $container->set('output', $output);

        /** @var Configuration $configuration */
        $configuration = $container->get(Configuration::class);
        $configuration->parse(new File($confFilePath));

        return $container;
    }
}
