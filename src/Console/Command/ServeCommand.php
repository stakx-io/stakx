<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Console\Command;

use allejo\stakx\Compilation\Website;
use allejo\stakx\Exception\FileAwareException;
use allejo\stakx\Manager\AssetManager;
use allejo\stakx\RuntimeStatus;
use allejo\stakx\Server\LiveReload;
use allejo\stakx\Server\RouteMapper;
use allejo\stakx\Server\WebServer;
use allejo\stakx\Service;
use allejo\stakx\Utilities\StrUtils;
use Exception;
use Override;
use React\EventLoop\Loop;
use React\Socket\SocketServer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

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

            $this->configureConfigurationFile($input);

            /** @var Website $website */
            $website = $this->getContainer()->get(Website::class);

            /** @var AssetManager $assetManager */
            $assetManager = $this->getContainer()->get(AssetManager::class);

            /** @var RouteMapper $router */
            $router = $this->getContainer()->get(RouteMapper::class);
            $router->baseUrl = $website->configuration->getBaseUrl();

            $socket = new SocketServer($input->getOption('bind') . ':' . $input->getOption('port'));

            $liveReload = null;

            if (!$input->getOption('no-livereload'))
            {
                $target = rtrim($website->configuration->getTargetFolder(), '/');
                $liveReload = new LiveReload(Service::getWorkingDirectory(), [basename($target), 'vendor', 'node_modules']);
                $liveReload->watch();
            }

            $server = WebServer::create($router, $website->compiler, $assetManager, $liveReload);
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
}
