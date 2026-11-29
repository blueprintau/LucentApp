<?php

namespace Tests\Unit;

use App\Models\Post;
use BlueprintAU\Radiant\Testing\DatabaseTestCase;

/**
 * Database-layer testing with Radiant's DatabaseTestCase.
 *
 * Extend `BlueprintAU\Radiant\Testing\DatabaseTestCase` to test your
 * models and queries directly, without booting the Lucent application:
 *
 * - Every test runs against its own fresh in-memory SQLite database — no
 *   `.env`, no `DB_*` config, nothing to clean up. (By default the
 *   connection is a `FakeSqlConnection`: real SQL semantics plus statement
 *   recording and failure injection for error-handling tests. Override
 *   `useFakeConnection()` to return false to test the production driver.)
 *
 * - `createTables()` accepts model class-strings (folded into a table
 *   blueprint from the model's `#[Column]` attributes) or hand-built
 *   `Blueprint`s — and every table it creates is dropped again at teardown,
 *   so no state leaks between tests.
 *
 * - `assertTableCount()` / `assertRowExists()` / `assertRowMissing()` are
 *   built-in row-state assertions.
 *
 * This class is the template's reference for DB-backed tests — copy its
 * shape when testing your own models.
 */
final class PostModelTest extends DatabaseTestCase
{
    /**
     * Create the schema the test needs. Runs once per test, after the
     * connection is wired.
     */
    protected function setUpDatabase(): void
    {
        $this->createTables(Post::class);
    }

    public function test_save_persists_a_post(): void
    {
        $post = new Post('Hello Radiant', 'hello-radiant', 'First post body.');
        $post->save();

        // save() INSERTs and populates the auto-increment primary key.
        self::assertSame(1, $post->id);
        self::assertTrue($post->exists);

        $this->assertTableCount('posts', 1);
        $this->assertRowExists('posts', 'slug', 'hello-radiant');
    }

    public function test_where_finds_a_saved_post(): void
    {
        (new Post('Hello', 'hello', 'Body.'))->save();

        $found = Post::where('slug', '=', 'hello')->first();

        self::assertNotNull($found);
        self::assertSame('Hello', $found->title());
        self::assertSame('Body.', $found->body());
    }

    public function test_where_returns_null_when_not_found(): void
    {
        self::assertNull(Post::where('slug', '=', 'missing')->first());
    }

    public function test_each_test_gets_a_fresh_database(): void
    {
        // No save() has run in this test, yet the table exists and is
        // empty — the in-memory database is per-test.
        $this->assertTableCount('posts', 0);
    }
}
