<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Lucent\Http\Message\Response;
use Lucent\Http\Message\ServerRequest;
use Lucent\Support\Attributes\Bind;
use Lucent\Validation\Constraints\Length;
use Lucent\Validation\Constraints\Required;

/**
 * Example controller.
 *
 * Controllers are plain classes — no base class required.
 *
 * - `create` validates the request body with Lucent's constraint-based
 *   validation ($request->validate() takes Constraint objects), then
 *   persists a Post with Radiant's $post->save() (INSERT; the auto-increment
 *   PK is populated on the instance).
 *
 * - `show` demonstrates route model binding: the `#[Bind]` attribute makes
 *   Lucent resolve the type-hinted model parameter from the matching route
 *   placeholder (`/{post}` -> `Post $post`) and return a 404 if the record
 *   does not exist. Binding is opt-in — a bare Model type-hint is never
 *   auto-resolved.
 */
class PostController
{
    public function create(ServerRequest $request): Response
    {
        $result = $request->validate([
            'title' => new Length(min: 1, max: 255),
            'slug' => new Required(),
        ]);

        if ($result->hasErrors()) {
            return Response::json(['errors' => $result->errors()], 400);
        }

        $post = new Post(
            $result->requireValueAs('title', 'string'),
            $result->requireValueAs('slug', 'string'),
            $result->valueAs('body', 'string'),
        );

        $post->save();

        return Response::json([
            'message' => 'Post created',
            'id' => $post->id,
        ], 201);
    }

    public function show(#[Bind(resolve: 'slug')] Post $post): Response
    {
        return Response::json([
            'post' => [
                'id' => $post->id,
                'title' => $post->title(),
                'slug' => $post->slug(),
                'body' => $post->body(),
            ],
        ], 200);
    }
}
