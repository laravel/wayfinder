<?php

use App\Enums\OrderStatus;
use App\Http\Controllers\AnonymousMiddlewareController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\ClassReferenceController;
use App\Http\Controllers\DateTimeController;
use App\Http\Controllers\DisallowedMethodNameController;
use App\Http\Controllers\DomainController;
use App\Http\Controllers\DuplicateInertiaController;
use App\Http\Controllers\EloquentProductController;
use App\Http\Controllers\IgnoredController;
use App\Http\Controllers\InertiaController;
use App\Http\Controllers\InvokableController;
use App\Http\Controllers\InvokablePlusController;
use App\Http\Controllers\KeyController;
use App\Http\Controllers\MixedRouteController;
use App\Http\Controllers\ModelBindingController;
use App\Http\Controllers\ModularInertiaController;
use App\Http\Controllers\NamedInvokableController;
use App\Http\Controllers\NavigationItemController;
use App\Http\Controllers\Nested\NestedController;
use App\Http\Controllers\OptionalController;
use App\Http\Controllers\ParameterNameController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\Prism\Prism\PrismController as NestedPrismController;
use App\Http\Controllers\Prism\PrismController;
use App\Http\Controllers\ResourceTestController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SecretsController;
use App\Http\Controllers\SharedUriController;
use App\Http\Controllers\TwoRoutesSameActionController;
use App\Http\Controllers\UrlDefaultsController;
use App\Http\Middleware\UrlDefaultsMiddleware;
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

Route::get('/eloquent-products', [EloquentProductController::class, 'index'])->name('eloquent-products.index');
Route::get('/eloquent-products/{product}', [EloquentProductController::class, 'show'])->name('eloquent-products.show');
Route::get('/eloquent-products/{product}/featured', [EloquentProductController::class, 'featured'])->name('eloquent-products.featured');

Route::get('/date-time', [DateTimeController::class, 'show'])->name('date-time.show');
Route::get('/class-reference', [ClassReferenceController::class, 'show'])->name('class-reference.show');

Route::get('/dashboard', function () {
    return 'Dashboard';
})->name('dashboard');

Route::get('/', function () {
    return 'Home';
})->name('home');

Route::get('/invalid-js-name', function () {
    return 'Invalid JS name';
})->name('invalid#js@name');

Route::post('/optional/{parameter?}', [OptionalController::class, 'optional'])->name('optional');
Route::post('/many-optional/{one?}/{two?}/{three?}', [OptionalController::class, 'manyOptional']);
Route::post('/{locale?}', [OptionalController::class, 'locale']);

Route::get('/users/{user}', [ModelBindingController::class, 'show']);
Route::get('/users/by-token/{user:remember_token}', [ModelBindingController::class, 'nullableBinding']);

Route::middleware(UrlDefaultsMiddleware::class)->post('/with-defaults/{locale}', [UrlDefaultsController::class, 'onlyDefaults']);
Route::middleware(UrlDefaultsMiddleware::class)->post('/with-defaults/{locale}/also/{timezone}', [UrlDefaultsController::class, 'mixedDefaults']);
Route::get('/{locale?}', fn (?string $locale = null) => $locale)->name('landing')->where('locale', 'en|nl');
Route::middleware(UrlDefaultsMiddleware::class)->post('/with-several-defaults/{locale}/{desk}/{page?}', [UrlDefaultsController::class, 'severalDefaults']);
Route::middleware(UrlDefaultsMiddleware::class)->post('/with-scoped-defaults/{team:slug}', [UrlDefaultsController::class, 'scopedDefaults']);
Route::middleware(UrlDefaultsMiddleware::class)->post('/with-request-defaults/{account}/edit', [UrlDefaultsController::class, 'requestDefaults']);
Route::middleware(UrlDefaultsMiddleware::class)->post('/with-quoted-defaults/{quoted}', [UrlDefaultsController::class, 'quotedDefaults']);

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

Route::get('/two-routes-one-action-1', [TwoRoutesSameActionController::class, 'same']);
Route::get('/two-routes-one-action-2', [TwoRoutesSameActionController::class, 'same']);

Route::get('/shared-uri/{name}', SharedUriController::class);
Route::post('/shared-uri/{name}', SharedUriController::class);
Route::match(['put', 'patch'], '/shared-uri/{name}', SharedUriController::class);

Route::match(['QUERY'], '/search', [SearchController::class, 'index'])->name('search.index');
Route::match(['GET', 'QUERY'], '/search/{type}', [SearchController::class, 'show'])->name('search.show');
Route::match(['GET', 'LOCK'], '/lockers', fn () => '')->name('lockers.show');

Route::get('/disallowed/delete', [DisallowedMethodNameController::class, 'delete']);
Route::get('/disallowed/404', [DisallowedMethodNameController::class, '404'])->name('disallowed.404');
Route::get('/disallowed/2fa', [DisallowedMethodNameController::class, '2fa'])->name('2fa.disallowed');
Route::get('/disallowed/default', [DisallowedMethodNameController::class, 'default'])->name('default.login');
Route::get('/disallowed/public', [DisallowedMethodNameController::class, 'public'])->name('public.assets');
Route::get('/disallowed/static', [DisallowedMethodNameController::class, 'static'])->name('static.files');
Route::get('/navigation-items/{item}/options', [NavigationItemController::class, 'options']);

Route::get('/anonymous-middleware', [AnonymousMiddlewareController::class, 'show']);

Route::get('/package-route', function () {
    //
})->name('my-package::store');

Route::get('/statuses/{status}', fn (OrderStatus $status) => ['status' => $status])->name('statuses.show');

Route::get('/dashed-route', function () {
    return 'Dashed';
})->name('my-dashed-route');

Route::prefix('/projects/application')->name('projects.application.')->group(function () {
    Route::get('/customer-sector', fn () => 'ok')->name('customer-sector');
});

Route::prefix('/dashed-parent/admin')->name('dashed-parent.admin.')->group(function () {
    Route::get('/items', fn () => 'ok')->name('items');
});

Route::prefix('/api/v1')->name('api.v1.')->group(function () {
    Route::get('/tasks', fn () => 'ok')->name('tasks');

    Route::prefix('/tasks/{task}/task-status')->name('task-status.')->group(function () {
        Route::get('/', fn () => 'ok')->name('index');
    });
});

Route::get('/inertia/dashboard', [InertiaController::class, 'dashboard'])->name('inertia.dashboard');
Route::get('/inertia/settings', [InertiaController::class, 'settings'])->name('inertia.settings');
Route::get('/inertia/profile', [InertiaController::class, 'profile'])->name('inertia.profile');
Route::get('/inertia/replaces-shared', [InertiaController::class, 'replacesShared'])->name('inertia.replaces-shared');
Route::get('/inertia/unsafe', [InertiaController::class, 'unsafe'])->name('inertia.unsafe');
Route::get('/inertia/conditional', [InertiaController::class, 'conditional'])->name('inertia.conditional');
Route::get('/inertia/users-list', [InertiaController::class, 'usersList'])->name('inertia.users-list');

Route::get('/inertia/modular/login', [ModularInertiaController::class, 'login'])->name('inertia.modular.login');
Route::get('/inertia/modular/register', [ModularInertiaController::class, 'register'])->name('inertia.modular.register');
Route::get('/inertia/modular/missing', [ModularInertiaController::class, 'missing'])->name('inertia.modular.missing');

Route::get('/inertia/duplicate', [DuplicateInertiaController::class, 'duplicate'])->name('inertia.duplicate');
Route::get('/inertia/duplicate-with-data', [DuplicateInertiaController::class, 'duplicateWithData'])->name('inertia.duplicate.with-data');

Route::get('/api/status', [ApiController::class, 'status'])->name('api.status');
Route::get('/api/users', [ApiController::class, 'users'])->name('api.users');

Route::get('/products/{product}', [ResourceTestController::class, 'show'])->name('products.show');
Route::get('/products', [ResourceTestController::class, 'index'])->name('products.index');
Route::get('/products/wrapped', [ResourceTestController::class, 'wrapped'])->name('products.wrapped');
Route::get('/products/unwrapped', [ResourceTestController::class, 'unwrapped'])->name('products.unwrapped');
Route::get('/categories/json-api/{category}', [ResourceTestController::class, 'jsonApi'])->name('categories.jsonApi');
Route::get('/categories/json-api', [ResourceTestController::class, 'jsonApiCollection'])->name('categories.jsonApi.collection');
Route::get('/users-resource/{user}', [ResourceTestController::class, 'user'])->name('users-resource.show');
Route::get('/users-resource', [ResourceTestController::class, 'users'])->name('users-resource.index');
Route::get('/users-json-api/{user}', [ResourceTestController::class, 'userJsonApi'])->name('users-json-api.show');

Route::get('/prism', [PrismController::class, 'index'])->name('prism.index');
Route::get('/prism/nested', [NestedPrismController::class, 'nested'])->name('prism.prism.nested');

Route::prefix('mixed')->name('mixed.')->group(function () {
    Route::get('items', [MixedRouteController::class, 'index'])->name('items');
    Route::get('items/{item}', [MixedRouteController::class, 'edit'])->name('items.edit');
    Route::patch('items/{item}', [MixedRouteController::class, 'update'])->name('items.update');
});

Route::get('ignored-controller', [IgnoredController::class, 'index'])->name('ignored.index');
Route::get('secrets', [SecretsController::class, 'index'])->name('secrets.index');
Route::get('secrets/reveal', [SecretsController::class, 'reveal'])->name('secrets.reveal');
Route::get('secrets/resource', [SecretsController::class, 'resource'])->name('secrets.resource');

Route::get('/photos', fn () => 'ok')->name('photos.index');
Route::get('/photos/window', fn () => 'ok')->name('photos.index.window');

Route::get('/albums/recent', fn () => 'ok')->name('albums.index.recent');

Route::get('/backups/{backup}/download', fn () => 'ok')->name('backups.download.show');
Route::post('/backups/{backup}/download', fn () => 'ok')->name('backups.download.download');

Route::get('/closure-json/first', fn () => response()->json(['first' => 1]))->name('closure-json.first');
Route::get('/closure-json/second', fn () => response()->json(['second' => 'two']))->name('closure-json.second');
Route::get('/closure-json/unnamed', fn () => response()->json(['unnamed' => true]));

Route::redirect('/old-photos', '/photos')->name('photos.redirect');
