<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;

/**
 * Every address of the bundle, asked by somebody who gets everything wrong: ids that do not exist, numbers that are texts, lists that are no lists,
 * half a document. A person may be told no; nobody may see an error page. A new address comes along by itself.
 *
 * @phpstan-require-extends \Symfony\Bundle\FrameworkBundle\Test\WebTestCase
 */
trait DoesEverythingWrong
{
    private const array ODD = [null, '', ' ', -1, 0, 1.0E+30, true, [], [
        'a', [
            'b' => null,
        ]], [
            'a' => [
                'b' => [1],
            ],
        ], "💥'\"<script>{{7*7}}%s", '2026-13-45', '0000-00-00', '00000000-0000-7000-8000-000000000000', '1,5'];

    private const array QUERIES = ['page=-1&limit=-5', 'page=abc&limit=0', 'limit=999999999&page=99999999', 'search[]=x&sort[]=y&sortBy[]=z', 'search=%25_%27%22%00&sortBy=nope&sortOrder=sideways', 'locale=xx&_locale=xx', 'locale[]=nl&_locale[]=nl', 'filter=no&range=x', 'filter[a][]=1&range[a]=2', 'ids=&ids[]=1', 'from=2026-13-40&until=x&date=9999999-1-1', 'chip[]=1&kind[]=2&q[]=5&code[]=1'];

    private const array BODIES = ['', 'no json', 'null', '[]', '"text"', '123', '{}', "\xff\xfe", '{"units":{"x":"y"},"ids":"x","order":[],"quantities":"a","items":{"a":[]},"name":[],"orders":[[]]}'];

    private const array FORMS = [[
        'product' => ['x'],
        'item' => ['y'],
        'units' => ['z'],
        'email' => ['x'],
        'code' => ['x'],
        'text' => ['x'],
    ], [
        'product' => 'x',
        'item' => 'y',
        'units' => '-3',
        'hive_flow' => 'x',
    ], [
        'units' => '99999999999999999999',
        'hive_flow' => [
            'a' => [
                'b' => ['c'],
            ],
        ],
    ]];

    /**
     * Sulu's own list builder is not there without Sulu; the journeys in the browser open these.
     */
    private const array NEEDS_SULU = ['hive_forms_list'];

    /**
     * @var array<string, string> what went wrong, by address and message
     */
    private array $broken = [];

    /**
     * @param list<string> $ids of things that exist
     *
     * @return array<string, string>
     */
    private function doEverythingWrong(array $ids): array
    {
        $this->client->catchExceptions(true);
        $router = self::getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        foreach ($router->getRouteCollection()->all() as $name => $route) {
            if (str_starts_with($name, 'hive_')) {
                $this->misuse($route, $ids);
            }
        }

        // "Not found" is an answer; anything else that is logged went wrong behind a page that looked fine.
        foreach (RecordingLogger::errors() as $error) {
            str_contains($error, 'Symfony\Component\HttpKernel\Exception') || str_contains($error, 'Sulu list services') || $this->broken['logged: ' . mb_strcut($error, 0, 250)] ??= '';
        }
        RecordingLogger::forget();

        return $this->broken;
    }

    /**
     * @param list<string> $ids
     */
    private function misuse(Route $route, array $ids): void
    {
        $paths = array_values(array_unique(array_map(static fn (string $id): string => self::path($route, $id), ['x', "a'b💥", str_repeat('x', 300), ...$ids])));
        $methods = $route->getMethods() ?: ['GET', 'POST'];
        foreach ($methods as $method) {
            foreach ($paths as $path) {
                if ($method === 'GET') {
                    $this->ask($method, $path) < 400 && array_map(fn (string $query): int => $this->ask($method, $path . '?' . $query), self::QUERIES);

                    continue;
                }
                array_map(fn (string $body): int => $this->ask($method, $path . '?locale=en', $body), self::BODIES);
                str_starts_with($path, '/admin') || array_map(fn (array $form): int => $this->ask($method, $path, null, $form), self::FORMS);
                if (\in_array($method, ['PUT', 'POST'], true)) {
                    $this->twist($method, $path);
                }
            }
        }
    }

    /**
     * What the address gives, sent back with one field wrong at a time.
     */
    private function twist(string $method, string $path): void
    {
        if ($this->ask('GET', $path . '?locale=en') !== 200) {
            return;
        }
        $document = json_decode((string) $this->client->getResponse()->getContent(), true);
        foreach (\is_array($document) && ! array_is_list($document) && ! isset($document['_embedded']) ? array_keys($document) : [] as $field) {
            foreach (self::ODD as $odd) {
                $this->ask($method, $path . '?locale=en', (string) json_encode([
                    ...$document,
                    $field => $odd,
                ]));
            }
        }
    }

    /**
     * @param array<string, mixed> $form
     */
    private function ask(string $method, string $path, ?string $body = null, array $form = []): int
    {
        $this->client->request($method, $path, $form, server: $body === null ? [] : [
            'CONTENT_TYPE' => 'application/json',
        ], content: $body);
        $response = $this->client->getResponse();
        $address = (string) ($this->client->getRequest()->attributes->get('_route') ?? $path);
        if ($response->getStatusCode() >= 500 && ! \in_array($address, self::NEEDS_SULU, true)) {
            $message = preg_match('/<!--\s*(.*?)-->/s', (string) $response->getContent(), $found) === 1 ? $found[1] : (string) $response->getContent();
            $this->broken[$method . ' ' . $address . ': ' . mb_strcut((string) preg_replace('/[0-9a-f]{8}-[0-9a-f-]{27}/', 'ID', trim($message)), 0, 160)] ??= mb_strcut($path . ' ' . ($body ?? json_encode($form)), 0, 300);
        }

        return $response->getStatusCode();
    }

    private static function path(Route $route, string $id): string
    {
        return (string) preg_replace_callback('/\{!?(\w+)[^}]*\}/', static fn (array $name): string => $name[1] === '_locale' ? 'en' : rawurlencode($id), $route->getPath());
    }
}
