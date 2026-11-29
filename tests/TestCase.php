<?php

namespace Tests;

use BlueprintAU\Radiant\Database;
use BlueprintAU\Radiant\Database\Schema\Blueprint;
use Lucent\Application;
use Lucent\Facades\App;
use Lucent\Http\Message\ServerRequest;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * Base test case for feature tests — tests that exercise the Lucent
 * application end-to-end (HTTP requests through routes/api.php).
 *
 * For database-layer tests that don't need the application, prefer
 * Radiant's own `BlueprintAU\Radiant\Testing\DatabaseTestCase` — see
 * `Tests\Unit\PostModelTest` for the example.
 *
 * This case points the application at an in-memory sqlite database so
 * tests never touch a developer's real database and leave no files behind.
 */
abstract class TestCase extends PHPUnitTestCase
{
    /**
     * Use an in-memory sqlite database so tests never touch a developer's
     * real database and leave no files behind.
     */
    protected const TEST_DATABASE = ':memory:';

    /**
     * Point the application at an in-memory sqlite database and create the
     * tables for the given models, so tests never touch a developer's real
     * database.
     *
     * Uses {@see Application::setEnv()} to switch the in-memory environment
     * to sqlite (rebuilding Radiant's DatabaseManager), then creates each
     * model's table from its `#[Column]` attributes via
     * {@see Blueprint::fromMetadata()} — the same desired-state path the
     * `lucent sync` command uses.
     *
     * The in-memory database dies with the connection, so every test starts
     * from an empty database with no file I/O and nothing to clean up.
     *
     * @param array<class-string<\BlueprintAU\Radiant\Model>> $models
     */
    protected function setUpDatabase(array $models): void
    {
        $app = Application::getInstance();
        $app->setEnv([
            'DB_DRIVER' => 'sqlite',
            'DB_DATABASE' => self::TEST_DATABASE,
        ]);

        $connection = Database::sqlConnection();

        foreach ($models as $model) {
            $connection->create(Blueprint::fromMetadata($model));
        }
    }

    /**
     * Dispatch a fabricated HTTP request through the application.
     *
     * @param string $method HTTP method
     * @param string $uri URI path
     * @param array<string, mixed> $body Parsed body parameters
     * @return \Psr\Http\Message\ResponseInterface
     */
    protected function request(string $method, string $uri, array $body = [])
    {
        return App::handleHttpRequest(
            ServerRequest::create($method, $uri, body: $body),
        );
    }
}
