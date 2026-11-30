# Lucent

Starter project template for the [Lucent PHP framework](https://github.com/blueprintau/Lucent),
with [Radiant](https://github.com/blueprintau/radiant) as the database and ORM layer.

## Installation

Create a new project with Composer:

```bash
composer create-project blueprintau/lucentapp myapp
```

## Getting started

```bash
cd myapp
cp .env.example .env   # already done automatically by composer create-project
composer serve          # or: vendor/bin/lucent serve
```

The template is configured for MySQL by default; switch to SQLite by setting
`DB_DRIVER=sqlite` and pointing `DB_DATABASE` at a file path (relative paths
resolve against the project root) or `:memory:`.

## Example code

The template ships with a small, working example so you can see Lucent's
conventions in action. It's safe to delete once you start building.

- **Model** — `app/Models/Post.php` is a [Radiant](https://github.com/blueprintau/radiant)
  model: typed properties + `#[Column]` attributes declare the schema, and
  the table (`posts`) is named after the snake-cased plural of the class.
  Bring the table into your database with the diff-based synchronizer:

  ```bash
  vendor/bin/lucent sync
  ```

  `sync` discovers every model automatically from your composer PSR-4
  directories, diffs the desired schema against the live database, and
  applies only the difference. There are no migration files to author or
  track.

- **Controller** — `app/Http/Controllers/PostController.php` shows Lucent's
  constraint-based validation (`$request->validate([...])`) and Radiant
  persistence (`$post->save()`).

- **Route model binding** — the `show` method's `#[Bind] Post $post`
  parameter is resolved from the matching route placeholder (`/{post}`),
  returning a 404 if the record does not exist. Binding is opt-in: a bare
  `Post $post` type-hint is never auto-resolved.

- **Middleware** — `app/Http/Middleware/RequestLogger.php` shows a PSR-15
  middleware (logs each request, adds a response header). It's attached to
  the route group via `->middleware([RequestLogger::class])`.

- **Routes** — `routes/api.php` registers a REST-style group:

  ```bash
  curl -X POST http://localhost:8080/post/create -d 'title=Jane&slug=jane-doe'
  curl http://localhost:8080/post/1
  ```

- **CLI command** — `app/Console/Commands/HelloCommand.php` registered in
  `commands/hello.php`. Note that Lucent CLI commands don't support
  optional/default arguments, so a no-arg `hello` and a `hello {name}`
  variant are registered separately:

  ```bash
  vendor/bin/lucent hello
  vendor/bin/lucent hello Lucent
  ```

## Testing

The project ships with [PHPUnit](https://phpunit.de/) wired up, plus example
unit and feature tests to get you started.

```bash
composer test                # run the full test suite
composer test:unit           # run only the unit testsuite
composer test:feature        # run only the feature testsuite
composer test:coverage       # run with a text coverage report
```

Tests live in `tests/` and use the `Tests\` namespace:

```text
tests/
├── bootstrap.php     # Composer autoloader bootstrap
├── TestCase.php      # Base test case for feature tests (HTTP + database)
├── Unit/             # Unit tests
└── Feature/          # Feature tests (HTTP requests against a sqlite DB)
```

### Testing your database with Radiant's DatabaseTestCase

Radiant — Lucent's database layer — ships PHPUnit test cases under the
`BlueprintAU\Radiant\Testing\` namespace so your test suite doesn't have to
re-implement database wiring. Extend
`BlueprintAU\Radiant\Testing\DatabaseTestCase` and every test gets a fresh
in-memory SQLite database: no `.env`, no `DB_*` config, nothing to clean up.
Tables created through `createTables()` are dropped again at teardown, so no
state leaks between tests.

`tests/Unit/PostModelTest.php` is the template's worked example:

```php
<?php

namespace Tests\Unit;

use App\Models\Post;
use BlueprintAU\Radiant\Testing\DatabaseTestCase;

final class PostModelTest extends DatabaseTestCase
{
    protected function setUpDatabase(): void
    {
        // Accepts model class-strings (folded into a table blueprint from
        // the model's #[Column] attributes) or hand-built Blueprints.
        $this->createTables(Post::class);
    }

    public function test_save_persists_a_post(): void
    {
        $post = new Post('Hello Radiant', 'hello-radiant');
        $post->save();

        $this->assertTableCount('posts', 1);
        $this->assertRowExists('posts', 'slug', 'hello-radiant');

        $found = Post::where('slug', '=', 'hello-radiant')->first();
        self::assertSame('Hello Radiant', $found->title());
    }
}
```

By default the connection is a `FakeSqlConnection` — real SQL semantics on
an in-memory SQLite database, plus statement recording (`statements()`,
`sqls()`) and failure injection (`throwOn()`) for error-handling tests.
Override `useFakeConnection()` to return `false` to test the production
driver instead, `connectionConfig()` to point at a different database
(file-backed SQLite, MySQL, Postgres), or `additionalConnections()` to
register extra named connections for cross-connection tests. See
[Radiant's documentation](https://github.com/blueprintau/radiant) for the
full guide.

### Testing the application (feature tests)

Feature tests extend `Tests\TestCase` and dispatch real HTTP requests
through the application against a throwaway in-memory sqlite database, so
they never touch your real database. The `Tests\TestCase::setUpDatabase()`
helper builds each model's table from its `#[Column]` attributes — the same
path `vendor/bin/lucent sync` uses.

```php
<?php

namespace Tests\Feature;

use App\Models\Post;
use Tests\TestCase;

final class MyFeatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpDatabase([Post::class]);
    }

    public function test_something(): void
    {
        $response = $this->request('GET', '/post/1');
        $this->assertSame(200, $response->getStatusCode());
    }
}
```

## Structure

```text
myapp/
├── app/
│   ├── Console/Commands/   # CLI command classes
│   ├── Constraints/        # Custom validation constraints (extend Lucent\Validation\Constraint)
│   ├── Http/Controllers/   # HTTP controllers
│   ├── Http/Middleware/    # PSR-15 middleware
│   ├── Models/             # Radiant models
│   └── Providers/          # Service providers (extend Lucent\Container\ServiceProvider)
├── commands/               # CLI command definitions
├── routes/                 # HTTP route definitions
├── public/                 # Web entry point (index.php)
├── storage/                # Application storage
├── logs/                   # Log files
├── tests/                  # PHPUnit tests (Unit + Feature)
├── .env.example            # Environment template
├── .editorconfig           # Editor/IDE conventions
├── .gitattributes          # Git attributes & archive exclusions
└── composer.json
```

## Entry points

- **HTTP:** `public/index.php`
- **CLI:** `vendor/bin/lucent`

## License

MIT
