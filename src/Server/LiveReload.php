<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Server;

use Closure;
use React\EventLoop\Loop;
use React\Http\Message\Response;
use React\Stream\ThroughStream;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use SplObjectStorage;

/**
 * Watches the project for file changes and pushes a "reload" Server-Sent Event to every open browser tab.
 */
class LiveReload
{
    public const string ENDPOINT = '/__stakx/livereload';

    private const string SCRIPT = '<script>new EventSource("' . self::ENDPOINT . '").onmessage = () => location.reload();</script>';

    /** @var SplObjectStorage<ThroughStream, null> */
    private SplObjectStorage $clients;

    private string $signature;

    /** When the previous scan started, as a Unix timestamp */
    private int $lastScan;

    /** @var array<string, string> Content hashes of the files that have been edited while watching */
    private array $contentHashes = [];

    /**
     * @param string[] $ignored Folder names that will never be scanned (e.g. the build target)
     */
    public function __construct(private readonly string $root, private readonly array $ignored)
    {
        $this->clients = new SplObjectStorage();
        $this->lastScan = time();
        $this->signature = $this->snapshot();
    }

    /**
     * Start polling the project for changes and keeping open connections alive.
     *
     * @param Closure(): void $onChange Called after a file changes and before any browser is told to reload
     */
    public function watch(Closure $onChange, float $interval = 0.5): void
    {
        // ponytail: mtime polling of the whole project, swap in ext-inotify if large sites make this slow
        Loop::addPeriodicTimer($interval, function () use ($onChange): void {
            $signature = $this->snapshot();

            if ($signature !== $this->signature)
            {
                $this->signature = $signature;
                $onChange();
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
     * A fingerprint of every file's path, mtime, and size; catches edits, additions, and deletions.
     *
     * Modification times only have a resolution of one second, so a file may be edited again without its mtime or size
     * changing. Files that could have been edited since the previous scan have their contents fingerprinted too.
     */
    private function snapshot(): string
    {
        clearstatcache(true);

        // Filesystem timestamps can lag slightly behind the clock, so allow for an extra second
        $editedSince = $this->lastScan - 1;
        $this->lastScan = time();

        $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($this->root, RecursiveDirectoryIterator::SKIP_DOTS),
            fn (SplFileInfo $file) => !str_starts_with($file->getFilename(), '.') && !in_array($file->getFilename(), $this->ignored, true)
        ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD);

        $hash = hash_init('xxh3');

        foreach ($files as $file)
        {
            $path = $file->getPathname();
            hash_update($hash, $path);

            try
            {
                $mtime = $file->getMTime();
                hash_update($hash, $mtime . ':' . $file->getSize());

                if ($mtime >= $editedSince)
                {
                    $this->contentHashes[$path] = (string)@hash_file('xxh3', $path);
                }
            }
            catch (RuntimeException)
            {
                // The file was deleted mid-scan or is a dangling symlink
            }

            // Hashes are remembered so that the fingerprint doesn't change once an edit is no longer recent
            hash_update($hash, $this->contentHashes[$path] ?? '');
        }

        return hash_final($hash);
    }
}
