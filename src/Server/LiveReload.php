<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Server;

use React\EventLoop\Loop;
use React\Http\Message\Response;
use React\Stream\ThroughStream;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use SplObjectStorage;

/**
 * Pushes a "reload" Server-Sent Event to every open browser tab whenever a file in the project changes.
 */
class LiveReload
{
    public const string ENDPOINT = '/__stakx/livereload';

    private const string SCRIPT = '<script>new EventSource("' . self::ENDPOINT . '").onmessage = () => location.reload();</script>';

    /** @var SplObjectStorage<ThroughStream, null> */
    private SplObjectStorage $clients;

    private string $signature;

    /**
     * @param string[] $ignored Folder names that will never be scanned (e.g. the build target)
     */
    public function __construct(private readonly string $root, private readonly array $ignored)
    {
        $this->clients = new SplObjectStorage();
        $this->signature = $this->snapshot();
    }

    /**
     * Start polling the project for changes and keeping open connections alive.
     */
    public function watch(float $interval = 0.5): void
    {
        // ponytail: mtime polling of the whole project, swap in ext-inotify if large sites make this slow
        Loop::addPeriodicTimer($interval, function (): void {
            $signature = $this->snapshot();

            if ($signature !== $this->signature)
            {
                $this->signature = $signature;
                $this->broadcast("data: reload\n\n");
            }
        });

        // Comment lines are ignored by EventSource but stop idle connections from being dropped
        Loop::addPeriodicTimer(15, fn () => $this->broadcast(": ping\n\n"));
    }

    /**
     * Open a long-lived event stream for a browser tab.
     */
    public function connect(): Response
    {
        $stream = new ThroughStream();
        $this->clients->attach($stream);
        $stream->on('close', fn () => $this->clients->detach($stream));

        return new Response(200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
        ], $stream);
    }

    /**
     * Inject the reload client into HTML responses.
     */
    public function inject(Response $response): Response
    {
        if (!str_starts_with($response->getHeaderLine('Content-Type'), 'text/html'))
        {
            return $response;
        }

        $html = (string)$response->getBody();
        $pos = strripos($html, '</body>');
        $html = ($pos === false) ? $html . self::SCRIPT : substr_replace($html, self::SCRIPT, $pos, 0);

        return new Response($response->getStatusCode(), $response->getHeaders(), $html);
    }

    private function broadcast(string $message): void
    {
        foreach ($this->clients as $client)
        {
            $client->write($message);
        }
    }

    /**
     * A fingerprint of every file's path and mtime; catches edits, additions, and deletions.
     */
    private function snapshot(): string
    {
        $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($this->root, RecursiveDirectoryIterator::SKIP_DOTS),
            fn (SplFileInfo $file) => !str_starts_with($file->getFilename(), '.') && !in_array($file->getFilename(), $this->ignored, true)
        ));

        $hash = hash_init('xxh3');

        foreach ($files as $file)
        {
            hash_update($hash, $file->getPathname() . $file->getMTime());
        }

        return hash_final($hash);
    }
}
