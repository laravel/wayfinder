<?php

use App\Http\Controllers\AnonymousMiddlewareController;
use App\Http\Controllers\AuditEntryController;
use App\Http\Controllers\DisallowedMethodNameController;
use App\Http\Controllers\DomainController;
use App\Http\Controllers\InvokableController;
use App\Http\Controllers\InvokablePlusController;
use App\Http\Controllers\KeyController;
use App\Http\Controllers\ModelBindingController;
use App\Http\Controllers\NamedInvokableController;
use App\Http\Controllers\NavigationItemController;
use App\Http\Controllers\Nested\NestedController;
use App\Http\Controllers\OptionalController;
use App\Http\Controllers\ParameterNameController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SharedUriController;
use App\Http\Controllers\TwoRoutesSameActionController;
use App\Http\Controllers\UrlDefaultsController;
use App\Http\Middleware\UrlDefaultsMiddleware;
use App\Prism\Prism\Http\Controllers\PrismChatController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return 'Home';
})->name('home');

Route::get('/closure', fn () => 'ok');
Route::get('/export/{report}/{export}', fn () => 'Export')->name('export');
Route::get('/invokable-controller', InvokableController::class);
Route::get('/named-invokable-controller', NamedInvokableController::class)->name('invokable');
Route::get('/invokable-plus-controller', InvokablePlusController::class);
Route::post('/invokable-plus-controller', [InvokablePlusController::class, 'store']);

Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
Route::patch('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

Route::get('/dashboard', function () {
    return 'Dashboard';
})->name('dashboard');

Route::get('/invalid-js-name', function () {
    return 'Invalid JS name';
})->name('invalid#js@name');

Route::get('/', function () {
    return 'Home';
})->name('home');

Route::post('/optional/{parameter?}', [OptionalController::class, 'optional'])->name('optional');
Route::post('/many-optional/{one?}/{two?}/{three?}', [OptionalController::class, 'manyOptional']);

Route::get('/users/{user}', [ModelBindingController::class, 'show']);
Route::get('/audit-entries/{audit_entry}', [AuditEntryController::class, 'show']);

Route::middleware(UrlDefaultsMiddleware::class)->post('/with-defaults/{locale}', [UrlDefaultsController::class, 'onlyDefaults']);
Route::middleware(UrlDefaultsMiddleware::class)->post('/with-defaults/{locale}/also/{timezone}', [UrlDefaultsController::class, 'mixedDefaults']);
Route::middleware(UrlDefaultsMiddleware::class)->post('/with-scoped-defaults/{organization:slug}', [UrlDefaultsController::class, 'scopedDefaults']);

Route::get('/keys/{key}', [KeyController::class, 'show']);
Route::get('/keys/{key:uuid}/edit', [KeyController::class, 'edit']);

Route::get('/parameter-names/{camelCase}/camel', [ParameterNameController::class, 'camel']);
Route::get('/parameter-names/{StudlyCase}/studly', [ParameterNameController::class, 'studly']);
Route::get('/parameter-names/{snake_case}/snake', [ParameterNameController::class, 'snake']);
Route::get('/parameter-names/{SCREAMING_SNAKE_CASE}/screaming-snake', [ParameterNameController::class, 'screamingSnake']);

Route::domain('example.test')->get('/fixed-domain/{param}', [DomainController::class, 'fixedDomain']);
Route::domain('{defaultDomain}.au')->get('/default-parameters-domain/{param}', [DomainController::class, 'defaultParametersDomain']);

Route::get('/nested/controller', [NestedController::class, 'nested']);
Route::get('/nested/controller/child', [NestedController::class, 'child'])->name('nested.child');
Route::get('/nested/controller/child/grandchild', [NestedController::class, 'grandchild'])->name('nested.child.grandchild');

Route::get('/prism/chat', [PrismChatController::class, 'index']);

Route::get('/two-routes-one-action-1', [TwoRoutesSameActionController::class, 'same']);
Route::get('/two-routes-one-action-2', [TwoRoutesSameActionController::class, 'same']);

Route::get('/shared-uri/{name}', SharedUriController::class);
Route::post('/shared-uri/{name}', SharedUriController::class);
Route::match(['put', 'patch'], '/shared-uri/{name}', SharedUriController::class);

Route::match(['QUERY'], '/search', [SearchController::class, 'index'])->name('search.index');
Route::match(['GET', 'QUERY'], '/search/{type}', [SearchController::class, 'show'])->name('search.show');

Route::get('/disallowed/delete', [DisallowedMethodNameController::class, 'delete']);
Route::get('/disallowed/404', [DisallowedMethodNameController::class, '404'])->name('disallowed.404');
Route::get('/disallowed/2fa', [DisallowedMethodNameController::class, '2fa'])->name('2fa.disallowed');
Route::get('/disallowed/default', [DisallowedMethodNameController::class, 'default'])->name('default.login');
Route::get('/navigation-items/{item}/options', [NavigationItemController::class, 'options']);

Route::get('/anonymous-middleware', [AnonymousMiddlewareController::class, 'show']);

Route::get('/package-route', function () {
    //
})->name('my-package::store');

Route::prefix('/api/v1')->name('api.v1.')->group(function () {
    Route::get('/tasks', fn () => 'ok')->name('tasks');

    Route::prefix('/tasks/{task}/task-status')->name('task-status.')->group(function () {
        Route::get('/', fn () => 'ok')->name('index');
    });
});

Route::get('/photos', fn () => 'ok')->name('photos.index');
Route::get('/photos/window', fn () => 'ok')->name('photos.index.window');

Route::get('/albums/recent', fn () => 'ok')->name('albums.index.recent');

Route::redirect('/old-photos', '/photos')->name('photos.redirect');
