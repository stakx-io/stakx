<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Test\Server;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Runs the real `serve` command against a site on disk and edits its files.
 *
 * @internal
 */
#[CoversNothing]
class ServeReloadTest extends TestCase
{
    private string $site;

    private string $url = '';

    /** @var null|resource */
    private $process;

    protected function setUp(): void
    {
        $this->site = sys_get_temp_dir() . '/stakx-serve-' . bin2hex(random_bytes(6));

        $this->write('_config.yml', "title: Site1\ntarget: _site\npageviews: [_pages]\ndata: [_data]\ncollections:\n  - { name: posts, folder: _posts }\n");
        $this->write('_data/info.json', '{"v": "Data1"}');
        $this->write('_posts/one.md', "---\ntitle: Post1\n---\nBody1\n");
        $this->write('_pages/post.html.twig', "---\ncollection: posts\npermalink: /blog/%basename/\n---\n{{ this.title }}\n");
        $this->write('_pages/about.html.twig', "---\ntitle: About1\npermalink: /about/\n---\n{{ this.title }}\n");
        $this->write('_pages/index.html.twig', <<<'TWIG'
            ---
            title: Home
            permalink: /
            ---
            {{ site.title }} {{ data.info.v }}
            {% for p in collections.posts %}{{ p.title }} {{ p.content | striptags }}{% endfor %}
            {% for m in menu %}{{ m.title }}{% endfor %}
            TWIG);
    }

    protected function tearDown(): void
    {
        if (is_resource($this->process))
        {
            proc_terminate($this->process);
            proc_close($this->process);
        }

        new Filesystem()->remove($this->site);
    }

    /**
     * @param string[] $flags
     */
    #[DataProvider('provideChangesAreServedCases')]
    public function testChangesAreServed(array $flags, bool $fromAnotherFolder = false): void
    {
        $this->serve($flags, $fromAnotherFolder);

        $home = $this->get('/');
        $this->assertSame($flags === [], str_contains($home, 'EventSource'));

        foreach (['Site1', 'Data1', 'Post1', 'Body1', 'About1'] as $expected)
        {
            $this->assertStringContainsString($expected, $home);
        }

        $this->write('_config.yml', str_replace('Site1', 'Site2', (string)file_get_contents($this->site . '/_config.yml')));
        $this->write('_data/info.json', '{"v": "Data2"}');
        $this->write('_posts/one.md', "---\ntitle: Post2\n---\nBody2\n");
        $this->write('_posts/two.md', "---\ntitle: NewPost\n---\nNewBody\n");
        $this->write('_pages/about.html.twig', "---\ntitle: About2\npermalink: /moved/\n---\n{{ this.title }}\n");

        $this->waitFor('/', ['Site2', 'Data2', 'Post2', 'Body2', 'NewPost', 'About2']);
        $this->waitFor('/moved/', ['About2']);
        $this->waitFor('/blog/two/', ['NewPost']);
        $this->waitFor('/about/', ['404']);
    }

    /**
     * @return array<string, array{0: string[], 1?: bool}>
     */
    public static function provideChangesAreServedCases(): iterable
    {
        return [
            'livereload' => [[]],
            'no livereload' => [['--no-livereload']],
            'from another folder' => [[], true],
        ];
    }

    public function testRecoversFromErrorsAndDanglingSymlinks(): void
    {
        $this->serve();
        $this->get('/');

        $this->write('_pages/about.html.twig', "---\ntitle: [oops\npermalink: /about/\n---\nx\n");
        $this->waitFor('/', ['ParseException']);

        symlink('nowhere', $this->site . '/dangling.txt');
        $this->write('_pages/about.html.twig', "---\ntitle: Fixed\npermalink: /about/\n---\n{{ this.title }}\n");
        $this->waitFor('/about/', ['Fixed']);
    }

    public function testEditsWithinTheSameSecondAreServed(): void
    {
        $this->serve();
        $file = $this->site . '/_data/info.json';
        $mtime = time() + 5;

        foreach (['Data3', 'Data4', 'Data5'] as $value)
        {
            // Same size and same modification time; only the content differs
            file_put_contents($file, sprintf('{"v": "%s"}', $value));
            touch($file, $mtime);
            $this->waitFor('/', [$value]);
        }
    }

    private function write(string $path, string $content): void
    {
        new Filesystem()->dumpFile($this->site . '/' . $path, $content);
    }

    /**
     * @param string[] $flags
     */
    private function serve(array $flags = [], bool $fromAnotherFolder = false): void
    {
        $log = $this->site . '/.serve.log';
        $command = [PHP_BINARY, dirname(__DIR__, 2) . '/bin/stakx', 'serve', '--bind', '127.0.0.1', '--port', '0', ...$flags];
        $workingDirectory = $this->site;

        if ($fromAnotherFolder)
        {
            $workingDirectory = dirname($this->site);
            $command = [...$command, '--conf', basename($this->site) . '/_config.yml'];
        }

        $process = proc_open($command, [['file', '/dev/null', 'r'], ['file', $log, 'w'], ['file', $log, 'a']], $pipes, $workingDirectory);
        $this->assertIsResource($process);
        $this->process = $process;

        $this->poll(function () use ($log): bool {
            $found = preg_match('/Listening on (\S+)/', (string)file_get_contents($log), $matches) === 1;
            $this->url = $matches[1] ?? '';

            return $found;
        }, fn (): string => 'The server did not start: ' . file_get_contents($log));
    }

    private function get(string $path): string
    {
        $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);

        return (string)@file_get_contents($this->url . $path, false, $context);
    }

    /**
     * @param string[] $expected
     */
    private function waitFor(string $path, array $expected): void
    {
        $body = '';

        $this->poll(function () use ($path, $expected, &$body): bool {
            $body = $this->get($path);

            return array_all($expected, static fn (string $text): bool => str_contains($body, $text));
        }, static fn (): string => sprintf("Expected %s to contain: %s\n\n%s", $path, implode(', ', $expected), $body));
    }

    private function poll(callable $condition, callable $message): void
    {
        $deadline = microtime(true) + 10;

        while (!$condition())
        {
            if (microtime(true) > $deadline)
            {
                $this->fail($message());
            }

            usleep(50_000);
        }

        $this->addToAssertionCount(1);
    }
}
