<?php

use App\Http\Controllers\PostController;
use App\Http\Middleware\RequestLogger;
use Lucent\Facades\Route;

// Define your API routes here.
//
// This example registers a REST-style group. The route placeholder `{post}`
// matches the controller method parameter name (`Post $post`); because the
// parameter carries the `#[Bind]` attribute, Lucent resolves the record from
// the URL and returns a 404 if it does not exist.
Route::rest()->group('post')
    ->prefix('/post')
    ->defaultController(PostController::class)
    ->middleware([RequestLogger::class])
    ->post(path: '/create', method: 'create')
    ->get(path: '/{post}', method: 'show');