<?php

namespace Tests\Feature;

use App\Models\Post;
use Tests\TestCase;

/**
 * Example feature test.
 *
 * Dispatches real HTTP requests through the application (routes/api.php)
 * against a throwaway in-memory sqlite database, exercising the example
 * PostController end-to-end — constraint validation, Radiant persistence
 * and `#[Bind]` route model binding.
 */
final class ExampleFeatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpDatabase([Post::class]);
    }

    public function test_create_post(): void
    {
        $response = $this->request('POST', '/post/create', [
            'title' => 'Hello Lucent',
            'slug' => 'hello-lucent',
            'body' => 'First post.',
        ]);

        $this->assertSame(201, $response->getStatusCode());

        $decoded = json_decode((string) $response->getBody(), true);

        $this->assertSame('Post created', $decoded['message']);
        $this->assertArrayHasKey('id', $decoded);

        // The record should now exist in the database.
        $this->assertNotNull(Post::where('slug', '=', 'hello-lucent')->first());
    }

    public function test_create_post_returns_validation_errors(): void
    {
        $response = $this->request('POST', '/post/create', [
            'title' => '',
        ]);

        $this->assertSame(400, $response->getStatusCode());

        $decoded = json_decode((string) $response->getBody(), true);
        $this->assertArrayHasKey('errors', $decoded);
    }

    public function test_show_post_via_route_model_binding(): void
    {
        $post = new Post('John Doe', 'john-doe');
        $post->save();

        $response = $this->request('GET', '/post/' . $post->id);

        $this->assertSame(200, $response->getStatusCode());

        $decoded = json_decode((string) $response->getBody(), true);

        $this->assertSame('John Doe', $decoded['post']['title']);
        $this->assertSame('john-doe', $decoded['post']['slug']);

        // The RequestLogger middleware should have added this header.
        $this->assertSame('RequestLogger', $response->getHeaderLine('X-Lucent-Middleware'));
    }

    public function test_show_post_returns_404_when_not_found(): void
    {
        $response = $this->request('GET', '/post/99999');

        $this->assertSame(404, $response->getStatusCode());
    }
}
