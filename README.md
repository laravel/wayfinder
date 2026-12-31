<p align="center"><img src="./art/logo.svg" alt="Laravel Wayfinder"></p>

<p align="center">
<a href="https://github.com/laravel/wayfinder/actions"><img src="https://github.com/laravel/wayfinder/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/wayfinder"><img src="https://img.shields.io/packagist/dt/laravel/wayfinder" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/wayfinder"><img src="https://img.shields.io/packagist/v/laravel/wayfinder" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/wayfinder"><img src="https://img.shields.io/packagist/l/laravel/wayfinder" alt="License"></a>
</p>

## Introduction

Laravel Wayfinder bridges your Laravel backend and TypeScript frontend with zero friction. It automatically generates fully-typed TypeScript from your Laravel code. Stop manually maintaining route URLs, request types, and API contracts — Wayfinder keeps your frontend and backend perfectly in sync.


Wayfinder generates TypeScript for:

-   **Routes & Controller Actions** - Type-safe route functions with parameter validation
-   **Named Routes** - Access routes by their Laravel route names
-   **Form Requests** - TypeScript types derived from your validation rules
-   **Eloquent Models** - TypeScript interfaces matching your model attributes and relationships
-   **PHP Enums** - TypeScript types and constants for your enum cases
-   **Inertia.js Page Props** - Types for your Inertia page data
-   **Inertia Shared Data** - Types for data shared across all Inertia pages
-   **Broadcast Channels** - Type-safe channel name builders
-   **Broadcast Events** - Types for your WebSocket event payloads
-   **Environment Variables** - Typed `import.meta.env` for your Vite variables

## Installation

You may install Wayfinder via Composer:

```bash
composer require laravel/wayfinder
```

After installation, you may publish the configuration file:

```bash
php artisan vendor:publish --tag=wayfinder-config
```

Coming from 0.1 or `dev-next`? Follow the [upgrade guide](./UPGRADE.md).

## What Stays Stable

Wayfinder follows semantic versioning. Until 2.0, these keep working the way they do now:

-   The `wayfinder:generate` command, its options and its exit codes
-   The configuration file
-   The paths you import from
-   The signatures of the generated functions

The types Wayfinder reads from your code may get more precise in a minor release: an `unknown` can become a `string`, or a value can turn out to be nullable. That can turn up new type errors in your app, so commit your lock files.

[Ranger](https://github.com/laravel/ranger) and [Surveyor](https://github.com/laravel/surveyor), which read your code for Wayfinder, stay on 0.x and may change in any release.

## Generating TypeScript

To generate TypeScript files from your Laravel application, run the `wayfinder:generate` command:

```bash
php artisan wayfinder:generate
```

By default, Wayfinder outputs files to `resources/js/wayfinder`. You can customize this with the `--path` option:

```bash
php artisan wayfinder:generate --path=resources/ts/api
```

### Command Options

| Option        | Description                          |
| ------------- | ------------------------------------ |
| `--path`      | Output directory for generated files |
| `--base-path` | Comma-separated base paths to scan   |
| `--app-path`  | Comma-separated app paths to scan    |
| `--fresh`     | Clear the cache before generating    |

### Automating Generation

The Vite plugin runs the command when a build starts, and again when a PHP file changes:

```bash
npm install --save-dev @laravel/vite-plugin-wayfinder
```

```ts
import { wayfinder } from "@laravel/vite-plugin-wayfinder";

export default defineConfig({
    plugins: [
        wayfinder({
            patterns: ["routes/**/*.php", "app/**/*.php"],
        }),
    ],
});
```

You can leave `resources/js/wayfinder` out of version control. If your deploy script caches routes, run `php artisan route:clear` before the build, or Wayfinder reads the routes of the release before.

### When Something Fails

If one part of the app can't be read, the command still generates the rest. It names what is missing, keeps the files it wrote earlier and exits with an error.

## Routes & Controller Actions

Wayfinder generates TypeScript functions for every route in your application. These functions provide type-safe URL generation with full IDE autocomplete.

### Basic Usage

Given a Laravel controller:

```php
class PostController
{
    public function index() { /* ... */ }
    public function show(Post $post) { /* ... */ }
    public function store(StorePostRequest $request) { /* ... */ }
}
```

Wayfinder generates callable route functions:

```typescript
import { PostController } from "@/wayfinder/App/Http/Controllers/PostController";

// Get URL and method for a route
PostController.index();
// { url: '/posts', method: 'get' }

// Routes with parameters
PostController.show({ post: 1 });
// { url: '/posts/1', method: 'get' }
```

### URL Generation

Each route function includes a `.url()` method for generating just the URL string:

```typescript
PostController.index.url();
// '/posts'

PostController.show.url({ post: 42 });
// '/posts/42'

PostController.edit.url({ post: 42 });
// '/posts/42/edit'
```

### Query Parameters

Add query parameters to any route:

```typescript
PostController.index({ query: { page: 2, sort: "created_at" } });
// { url: '/posts?page=2&sort=created_at', method: 'get' }

PostController.index({ query: { active: [true, false] } });
// { url: '/posts?active[]=1&active[]=0', method: 'get' }

// Merge with existing query string
PostController.index({ mergeQuery: { page: 3 } });
```

### URL Defaults

A parameter with a default from `URL::defaults()` is optional. Wayfinder builds a literal default into the generated code. When the default depends on the request, tell the browser what it is:

```typescript
import { setUrlDefaults } from "@/wayfinder";

setUrlDefaults({ team: currentTeam.slug });
```

Building the URL without that value throws an error.

### Absolute URLs

URLs are relative to the current domain. Set a base to put an origin or a path in front of all of them:

```typescript
import { setUrlBase } from "@/wayfinder";

setUrlBase("https://example.com");

PostController.index.url();
// 'https://example.com/posts'
```

You can also pass a function. Routes with a domain of their own keep it.

### HTTP Method Variants

Routes are generated with method-specific variants:

```typescript
// Default uses the primary method
PostController.index(); // GET
PostController.store(); // POST
PostController.update({ post: 1 }); // PUT
PostController.destroy({ post: 1 }); // DELETE

// Explicit method selection
PostController.index.get();
PostController.index.head();
PostController.update.patch({ post: 1 });
```

Routes registered with the [`QUERY`](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Methods/QUERY) method, such as `Route::match(['QUERY'], '/search', ...)`, receive a `query` variant like any other verb:

```typescript
SearchController.index(); // { url: '/search', method: 'query' }
SearchController.index.query(); // { url: '/search', method: 'query' }
```

### Form-Safe Routes

HTML forms only support GET and POST methods. Wayfinder provides `.form` variants that automatically add Laravel's `_method` field for method spoofing:

```typescript
PostController.update.form({ post: 1 });
// { action: '/posts/1?_method=PATCH', method: 'post' }

PostController.destroy.form({ post: 1 });
// { action: '/posts/1?_method=DELETE', method: 'post' }

SearchController.index.form();
// { action: '/search?_method=QUERY', method: 'post' }
```

Use these with HTML forms, for example, in React:

```html
<form {...PostController.update.form({ post: post.id })}>
    <!-- fields -->
</form>
```

### Multiple Routes To The Same Action

If two or more routes point at the same controller method, Wayfinder can't tell which URL you meant from the action alone, so the generated export becomes a dictionary keyed by URI instead of a callable:

```php
Route::get('clients/{client}/payments', [ClientPaymentsController::class, 'index'])
    ->name('clients.payments.index');

Route::get('clients/{client}/payments-archive', [ClientPaymentsController::class, 'index'])
    ->name('clients.payments.archive');
```

```typescript
import { index } from "@/wayfinder/App/Http/Controllers/ClientPaymentsController";

// `index` is not callable directly — pick the URI you want:
index["/clients/{client}/payments"]({ client: 1 });
```

If two of those routes share a URI and differ only by verb, each key is prefixed with the verb, so you can still pick the one you want:

```php
Route::get('/exports/{report}', ExportController::class)
    ->name('exports.show');

Route::post('/exports/{report}', ExportController::class)
    ->middleware('throttle:5,1')
    ->name('exports.run');
```

```typescript
import ExportController from "@/wayfinder/App/Http/Controllers/ExportController";

ExportController["get /exports/{report}"]({ report: 1 });
ExportController["post /exports/{report}"]({ report: 1 });
```

A route that answers to more than one verb joins them with `|`, as in `ExportController["put|patch /exports/{report}"]`. Exports whose URIs are already unique keep the plain URI keys shown above.

In most cases it is easier to import the route by name instead, as described below.

## Named Routes

Wayfinder also generates files organized by route names, making it easy to access routes the same way you would with Laravel's `route()` helper.

Given routes defined with names:

```php
Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
```

Access them by name:

```typescript
import posts from "@/wayfinder/routes/posts";

posts.index();
// { url: '/posts', method: 'get' }

posts.show({ post: 1 });
// { url: '/posts/1', method: 'get' }
```

## Form Request Types

Wayfinder analyzes your Form Request validation rules and generates corresponding TypeScript types.

Given a Form Request:

```php
class StorePostRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'excerpt' => ['nullable', 'string'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string'],
            'meta' => ['nullable', 'array'],
            'meta.description' => ['nullable', 'string'],
        ];
    }
}
```

Wayfinder generates:

```typescript
export type Request = {
    title: string;
    body: string;
    excerpt?: string | null;
    tags?: string[] | null;
    meta?: {
        description?: string | null;
    } | null;
};
```

Import these types from the generated `types.d.ts` file. You can then use them with something like Inertia's [form helper](https://inertiajs.com/docs/v2/the-basics/forms#form-helper):

```typescript
import { App } from "@/wayfinder/types";

const form = useForm<App.Http.Controllers.PostController.Store.Request>();
```

### Types From a Route

`RequestOf` and `ResponseOf` read a route's types from its function, so you don't have to spell out the namespace:

```typescript
import type { RequestOf, ResponseOf } from "@/wayfinder";
import { store } from "@/wayfinder/App/Http/Controllers/PostController";

const form = useForm<RequestOf<typeof store>>();

type Created = ResponseOf<typeof store>;
```

For an Inertia route, `ResponseOf` is the page's props. When Wayfinder can't tell what a route answers with, it is `unknown`.

## Eloquent Models

Wayfinder generates TypeScript interfaces for your Eloquent models, including their attributes and relationships.

Given a model:

```php
class User extends Model
{
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_admin' => 'boolean',
    ];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
```

Wayfinder generates a TypeScript interface in `types.d.ts`:

```typescript
export namespace App.Models {
    export type User = {
        id: number;
        name: string;
        email: string;
        email_verified_at: string | null;
        is_admin: boolean;
        posts?: App.Models.Post[];
    };
}
```

Use these types in your frontend:

```typescript
import { App } from "@/wayfinder/types";

function displayUser(user: App.Models.User) {
    console.log(user.name, user.email);
}
```

Relations are optional, because Laravel only sends the ones you loaded. A relation listed in the model's `$with` is always there, so it's required.

The columns come from your database, or from your migrations when there's no database to ask. When neither says what a table has, the model's type only has what the code describes and accepts any other key, and the command tells you which models that affects. `@property` annotations fill the gap, and win over what the database says.

Attributes listed in `$hidden` are left out, as is anything marked with the `WayfinderIgnore` attribute — see [Leaving Things Out](#leaving-things-out).

## PHP Enums

Wayfinder converts PHP enums to TypeScript types and constants.

Given a PHP enum:

```php
enum PostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
```

Wayfinder generates both a type and constants:

```typescript
// Type for type-checking (in types.d.ts)
export namespace App.Enums {
    export type PostStatus = "draft" | "published" | "archived";
}

// Constants for runtime use (in App/Enums/PostStatus.ts)
export const Draft = "draft";
export const Published = "published";
export const Archived = "archived";

export const PostStatus = { Draft, Published, Archived } as const;
```

Use in your TypeScript:

```typescript
import PostStatus from "@/wayfinder/App/Enums/PostStatus";
import { App } from "@/wayfinder/types";

// Use constants
if (post.status === PostStatus.Published) {
    // ...
}

// Type-safe status
function setStatus(status: App.Enums.PostStatus) {
    // Only accepts 'draft', 'published', or 'archived'
}
```

A case can be left out of the generated enum, either always or only for some builds — see [Leaving Things Out](#leaving-things-out).

The cases of an enum without values use their names, which is what Laravel sends in JSON.

### Enum Methods

Enums often carry methods alongside their cases:

```php
enum PostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Live',
            self::Archived => 'Archived',
        };
    }

    public function isVisible(): bool
    {
        return $this === self::Published;
    }
}
```

Set `WAYFINDER_GENERATE_ENUM_METHODS=true` and Wayfinder calls each method on each case and writes the results to a companion constant, keyed by case value:

```typescript
export const PostStatusMeta = {
    draft: { label: "Draft", isVisible: false },
    published: { label: "Live", isVisible: true },
    archived: { label: "Archived", isVisible: false },
} as const;
```

Because the keys are case values, a value straight from the server is the lookup key:

```typescript
import PostStatus, {
    PostStatusMeta,
} from "@/wayfinder/App/Enums/PostStatus";

PostStatusMeta[post.status].label;
PostStatusMeta[PostStatus.Published].isVisible;
```

Only methods that take no required arguments are called. Static, magic, protected and private methods are skipped, as are methods returning `void` or `never`, and any method marked with `WayfinderIgnore` — see [Leaving Things Out](#leaving-things-out).

If a method throws for one case, that case alone loses the entry, and the same goes for a value that has no TypeScript equivalent — a plain object, for instance. Strings, numbers, booleans, `null`, arrays, backed enums, `JsonSerializable`, `Arrayable` and `Stringable` all convert.

This runs your code at generation time, which is why it is off by default. Bear in mind that anything depending on the current locale, the database or the environment is frozen as it was when the command ran — a `label()` returning `__('post.draft')` bakes in one translation.

## Inertia.js Integration

Wayfinder provides first-class support for Inertia.js applications, automatically generating types for your page props and shared data.

### Page Props

Given an Inertia controller:

```php
class DashboardController
{
    public function index(): Response
    {
        return Inertia::render('Dashboard', [
            'stats' => [
                'users' => User::count(),
                'posts' => Post::count(),
            ],
            'recentActivity' => Activity::latest()->take(10)->get(),
        ]);
    }
}
```

Wayfinder generates types for the page props:

```typescript
export namespace Inertia.Pages {
    export type Dashboard = Inertia.SharedData & {
        stats: {
            users: number;
            posts: number;
        };
        recentActivity: App.Models.Activity[];
    };
}
```

Use in your Vue or React components:

```vue
<script setup lang="ts">
import { Inertia } from "@/wayfinder/types";

defineProps<Inertia.Pages.Dashboard>();
</script>
```

### Types From Other Tools

A class Wayfinder has no type for becomes `unknown`. If another tool declares its type globally, as `spatie/laravel-typescript-transformer` does for data objects, list the class in `config/wayfinder.php`:

```php
'generate' => [
    'global_types' => ['App\\Data\\*'],
],
```

Wayfinder then refers to the global type, such as `globalThis.App.Data.SeatRow`, wherever it would have written the class. It doesn't check that the type exists, so make sure the file that declares it is part of your TypeScript project.

### Shared Data

Wayfinder also types your shared Inertia data from the `HandleInertiaRequests` middleware:

```typescript
export namespace Inertia {
    export type SharedData = {
        auth: {
            user: App.Models.User | null;
        };
        flash: {
            success: string | null;
            error: string | null;
        };
    };
}
```

If several Inertia middleware share data, or your code calls `Inertia::share()`, the type covers them all: a prop that isn't on every page is optional.

Wayfinder also writes `inertia-config.d.ts`, which augments `@inertiajs/core`'s `InertiaConfig` so `usePage().props` knows your shared data without any setup. If your app already declares `sharedPageProps` itself (the starter kits do, in `resources/js/types/global.d.ts`), the two declarations clash: TypeScript reports an error when `skipLibCheck` is off, and otherwise silently keeps whichever file it reads first. Remove your declaration to use Wayfinder's, or set `generate.inertia.config` to `false` to keep yours.

## Broadcast Channels

Wayfinder generates type-safe helpers for Laravel broadcast channels.

Given channel definitions in `routes/channels.php`:

```php
Broadcast::channel('orders.{orderId}', function ($user, $orderId) {
    return $user->canViewOrder($orderId);
});

Broadcast::channel('user.{userId}.notifications', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
```

Wayfinder generates:

```typescript
export type BroadcastChannel =
    | `orders.${string | number}`
    | `user.${string | number}.notifications`;

export const BroadcastChannels = {
    orders: (orderId: string | number) => `orders.${orderId}` as const,
    user: (userId: string | number) => ({
        notifications: `user.${userId}.notifications` as const,
    }),
};
```

Use with Laravel Echo:

```typescript
import { BroadcastChannels } from "@/wayfinder/broadcast-channels";
import Echo from "laravel-echo";

// Type-safe channel subscription
Echo.private(BroadcastChannels.orders(orderId)).listen("OrderShipped", (e) => {
    console.log(e.trackingNumber);
});

Echo.private(BroadcastChannels.user(userId).notifications).listen(
    "NewNotification",
    (e) => {
        // ...
    },
);
```

## Broadcast Events

Wayfinder generates types for your broadcast events.

Given a broadcast event:

```php
class OrderShipped implements ShouldBroadcast
{
    public function __construct(
        public int $orderId,
        public string $trackingNumber,
        public string $carrier,
    ) {
        //
    }

    public function broadcastOn(): Channel
    {
        return new PrivateChannel('orders.' . $this->orderId);
    }
}
```

Wayfinder generates:

```typescript
export type BroadcastEvent =
    | ".App\\Events\\OrderShipped"
    | ".App\\Events\\UserNotification";

export const BroadcastEvents = {
    App: {
        Events: {
            OrderShipped: ".App\\Events\\OrderShipped",
            UserNotification: ".App\\Events\\UserNotification",
        },
    },
} as const;

// Event payload types in types.d.ts
export namespace App.Events {
    export type OrderShipped = {
        orderId: number;
        trackingNumber: string;
        carrier: string;
    };
}
```

### Laravel Echo Vue/React Integration

If you have `@laravel/echo-vue` or `@laravel/echo-react` installed, Wayfinder generates type augmentations:

```typescript
// echo-broadcast-events.d.ts
declare global {
    interface Events {
        ".App\\Events\\OrderShipped": {
            orderId: number;
            trackingNumber: string;
            carrier: string;
        };
    }
}

export {};
```

This provides full type safety when listening to events:

```typescript
import { useEcho } from "@laravel/echo-vue";
import { BroadcastEvents } from "@/wayfinder/broadcast-events";

useEcho("orders." + orderId, BroadcastEvents.App.Events.OrderShipped, (e) => {
    // e is fully typed!
    console.log(e.trackingNumber);
});
```

## Environment Variables

Wayfinder generates TypeScript declarations for your Vite environment variables (those prefixed with `VITE_`).

Given a `.env` file:

```
VITE_APP_NAME="My App"
VITE_API_URL=https://api.example.com
VITE_PUSHER_KEY=your-key
```

Wayfinder generates `vite-env.d.ts`:

```typescript
/// <reference types="vite/client" />

interface ImportMetaEnv {
    readonly VITE_APP_NAME: string;
    readonly VITE_API_URL: string;
    readonly VITE_PUSHER_KEY: string;
}

interface ImportMeta {
    readonly env: ImportMetaEnv;
}
```

This provides autocomplete and type-checking for `import.meta.env`:

```typescript
// TypeScript knows this is a string
const appName = import.meta.env.VITE_APP_NAME;
```

## Leaving Things Out

Some of what Wayfinder can see should not reach the browser. Mark it with the `WayfinderIgnore` attribute and nothing is generated for it:

```php
use Laravel\Wayfinder\Attributes\WayfinderIgnore;

#[WayfinderIgnore]
class InternalController
{
    // No action file, no route helper, no request type.
}
```

The attribute works on a controller class or a single action, a model, an enum or one of its cases or methods, a broadcast event or channel, and on a model's accessors and relations:

```php
class UserController
{
    public function index() { /* generated */ }

    #[WayfinderIgnore]
    public function impersonate() { /* not generated */ }
}
```

```php
class User extends Model
{
    #[WayfinderIgnore]
    public function auditEntries(): HasMany
    {
        return $this->hasMany(AuditEntry::class);
    }
}
```

Dropping an action drops everything that hangs off it: the route helper, the form variant, the page type, and the request type. Dropping a model drops relations that point at it, since there is no type left to point to.

### Keeping Something For Some Builds Only

Some declarations belong in local builds and nowhere else: a fake source provider, a seeding endpoint, a debug page. Pass `unless` and the declaration is kept only while the condition holds:

```php
// config/services.php
'fake_source_provider' => env('FAKE_SOURCE_PROVIDER', false),

// App\Enums\SourceProvider
enum SourceProvider: string
{
    case Github = 'github';
    case Gitlab = 'gitlab';

    #[WayfinderIgnore(unless: 'services.fake_source_provider')]
    case GitFake = 'gitfake';
}
```

Locally, with the flag on:

```typescript
export type SourceProvider = "github" | "gitlab" | "gitfake";
```

In production, with the flag off or missing:

```typescript
export type SourceProvider = "github" | "gitlab";
```

`when` is the other way round, for something to leave out while a condition holds rather than keep:

```php
class DebugController
{
    #[WayfinderIgnore(when: 'services.hide_debug_tools')]
    public function dump() { /* ... */ }
}
```

Either takes a config key, or a `[class, method]` callable for a condition with real logic behind it:

```php
#[WayfinderIgnore(unless: [SourceProviders::class, 'fakeEnabled'])]
```

Whatever you pass is answered when the files are generated, by the environment generating them. Wayfinder's output is regenerated per build, so each build gets the answer for where it runs. Nothing is remembered between builds: the analysis cache holds the condition, never the answer to it.

| Condition | `unless` | `when` |
| --------- | -------- | ------ |
| Passes | Kept | Left out |
| Fails, or the config key is missing | Left out | Kept |
| Cannot be read | Left out | Left out |

A condition Wayfinder cannot read leaves the declaration out whichever argument it was written with, so a typo shows up as a type error rather than shipping something. Only a config key or a callable counts as a condition, so `#[WayfinderIgnore(true)]` is not a way to switch a marker on or off — it is a marker with no condition, which leaves the declaration out. Passing both arguments is allowed and each can only add hiding, so `unless` keeping something does not override `when` leaving it out. Reach for one or the other.

One consequence worth planning for: the production build genuinely does not have the member, so code that reads it has to sit somewhere the production build never typechecks.

### Payload Keys

An attribute cannot go on an array key, so mark those with a comment instead. Put `@wayfinder-ignore` above the key or at the end of its line:

```php
return Inertia::render('Profile', [
    'name' => $user->name,
    'apiToken' => $user->api_token, // @wayfinder-ignore
    'billing' => [
        'plan' => $user->plan,
        // @wayfinder-ignore
        'stripeId' => $user->stripe_id,
    ],
]);
```

```typescript
export type Profile = Inertia.SharedData & {
    name: string;
    billing: { plan: string };
};
```

The key is gone, not emptied, so code that still reads it fails to compile. This works anywhere Wayfinder reads an array: page props, `toArray()` on a resource, `broadcastWith()`, and the rules of a form request.

A marker hides a member from its own type. If something else hands the same value out under a key of its own, that key needs its own marker.

For a plain database column on a model, Eloquent's `$hidden` and `#[Hidden]` already keep it out, and Wayfinder follows them.

### Traits

Nothing is generated for a trait, so a marker on the trait itself has nothing to hide. Mark the members inside it, which works whether the trait is used by one model or twenty:

```php
trait HasAvatar
{
    #[WayfinderIgnore]
    public function avatarPath(): Attribute { /* ... */ }
}
```

### Markers From Other Packages

To honor an attribute you cannot change, or a different comment tag, list them in `config/wayfinder.php`:

```php
'ignore' => [
    'attributes' => [\Vendor\Package\Attributes\Internal::class],
    'tags' => ['wayfinder-ignore', 'ignore'],
],
```

Your own attributes need no registration. Any attribute implementing `Laravel\Surveyor\Contracts\Ignored` is honored.

## Configuration

The configuration file is located at `config/wayfinder.php`:

```php
return [
    'generate' => [
        // Leave declarations out of the generated files
        'ignore' => [
            // Attribute classes treated the same as Laravel\Wayfinder\Attributes\WayfinderIgnore
            'attributes' => [],
            // Comment tags that leave out the array key they sit on
            'tags' => ['wayfinder-ignore'],
        ],
        'route' => [
            'actions' => env('WAYFINDER_GENERATE_ROUTE_ACTIONS', true),
            'named' => env('WAYFINDER_GENERATE_NAMED_ROUTES', true),
            'form_variant' => env('WAYFINDER_GENERATE_FORM_VARIANT', true),
            'ignore' => [
                // Patterns to ignore for URLs (e.g. 'nova-api/*')
                'urls' => [],
                // Patterns to ignore for route names (e.g. 'nova.*')
                'names' => ['boost.*', 'nova.*'],
            ],
        ],
        'models' => env('WAYFINDER_GENERATE_MODELS', true),
        'inertia' => [
            'shared_data' => env('WAYFINDER_GENERATE_INERTIA_SHARED_DATA', true),
            'component' => env('WAYFINDER_GENERATE_INERTIA_COMPONENT', false),
            // Augment @inertiajs/core's InertiaConfig with the shared data and error types
            'config' => env('WAYFINDER_GENERATE_INERTIA_CONFIG', true),
        ],
        'broadcast' => [
            'channels' => env('WAYFINDER_GENERATE_BROADCAST_CHANNELS', true),
            'events' => env('WAYFINDER_GENERATE_BROADCAST_EVENTS', true),
        ],
        'environment_variables' => env('WAYFINDER_GENERATE_ENVIRONMENT_VARIABLES', true),
        'enums' => env('WAYFINDER_GENERATE_ENUMS', true),
        'enum_methods' => env('WAYFINDER_GENERATE_ENUM_METHODS', false),
        // Classes whose types another tool declares globally (e.g. 'App\\Data\\*')
        'global_types' => [],
    ],

    'cache' => [
        'enabled' => env('WAYFINDER_CACHE_ENABLED', true),
        'directory' => env('WAYFINDER_CACHE_DIRECTORY', storage_path('wayfinder-cache')),
    ],

    'memory_limit' => env('WAYFINDER_MEMORY_LIMIT'),
];
```

### Configuration Options

| Option                           | Description                            | Default                   |
| -------------------------------- | -------------------------------------- | ------------------------- |
| `generate.ignore.attributes`     | Extra attributes that leave a declaration out | `[]`               |
| `generate.ignore.tags`           | Comment tags that leave an array key out | `['wayfinder-ignore']`  |
| `generate.route.actions`         | Generate controller action files       | `true`                    |
| `generate.route.named`           | Generate named route files             | `true`                    |
| `generate.route.form_variant`    | Include `.form` method variants        | `true`                    |
| `generate.route.ignore.urls`     | URL patterns to ignore                 | `[]`                      |
| `generate.route.ignore.names`    | Route name patterns to ignore          | `['boost.*', 'nova.*']`   |
| `generate.models`                | Generate model types                   | `true`                    |
| `generate.inertia.shared_data`   | Generate Inertia shared data types     | `true`                    |
| `generate.inertia.component`     | Type the `component` of Inertia route helpers | `false`            |
| `generate.inertia.config`        | Write `inertia-config.d.ts`, typing shared data and errors in `@inertiajs/core` | `true` |
| `generate.broadcast.channels`    | Generate broadcast channel helpers     | `true`                    |
| `generate.broadcast.events`      | Generate broadcast event types         | `true`                    |
| `generate.environment_variables` | Generate Vite env variable types       | `true`                    |
| `generate.enums`                 | Generate PHP enum types                | `true`                    |
| `generate.enum_methods`          | Resolve enum methods for each case     | `false`                   |
| `generate.global_types`          | Classes whose types are declared globally by another tool | `[]`   |
| `cache.enabled`                  | Enable caching for faster regeneration | `true`                    |
| `cache.directory`                | Directory for cache files              | `storage/wayfinder-cache` |
| `memory_limit`                   | What to run generation under           | `null`                    |

Generation analyzes your application's class graph, which takes more memory than
PHP's 128M default, so `wayfinder:generate` raises `memory_limit` to `1536M` when
it finds it set lower. Set `memory_limit` to say what to use instead, in
`php.ini`'s format (`'768M'`, `'2G'`, or `'-1'` for no limit). Wayfinder takes it
as given, higher or lower.

## Syncing Across Repositories

What if your Laravel API and your SPA/React Native/Front End application live in different repositories? Can you still use Wayfinder?

Sure! Simply adjust this GitHub Action workflow accordingly to sync your generated Wayfinder files between repositories. This workflow creates a new PR in the target repository whenever generated files change in the source repository.

> [!NOTE]
> This only works when the generated files are _committed_ to the target repository, otherwise there is nothing to diff in the PR.

```yaml
# =============================================================================
# WAYFINDER SYNC WORKFLOW
# =============================================================================
# This workflow syncs Wayfinder types from your Laravel API to another repo.
#
# SETUP:
# 1. Configure the variables below
# 2. Create a PAT with read/write repo access for both the source and target repos and add it as a secret named WAYFINDER_SYNC_PAT
# =============================================================================

name: Sync Wayfinder to Target Repo

# =============================================================================
# CONFIGURATION - Update these values for your project
# =============================================================================
env:
    # The repository to sync Wayfinder types TO (owner/repo format)
    TARGET_REPO: "your-org/your-repo"

    # Where Wayfinder generates types in THIS repo
    SOURCE_WAYFINDER_PATH: "resources/js/wayfinder"

    # Where Wayfinder types should be placed in the TARGET repo
    TARGET_WAYFINDER_PATH: "src/wayfinder"

    # PHP version for your Laravel app
    PHP_VERSION: "8.4"

    # Node version for building assets
    NODE_VERSION: "22"

# =============================================================================
# WORKFLOW - You probably don't need to modify anything below this line
# =============================================================================

on:
    push:
        branches:
            - main

jobs:
    sync-wayfinder:
        runs-on: ubuntu-latest

        steps:
            - name: Checkout API repo
              uses: actions/checkout@v4

            - name: Setup PHP
              uses: shivammathur/setup-php@v2
              with:
                  php-version: ${{ env.PHP_VERSION }}
                  extensions: mbstring, xml, ctype, json, curl

            - name: Setup Node.js
              uses: actions/setup-node@v4
              with:
                  node-version: ${{ env.NODE_VERSION }}

            - name: Install PHP dependencies
              run: composer install --no-interaction --prefer-dist

            - name: Create SQlite database
              run: touch database/database.sqlite

            - name: Run migrations
              run: php artisan migrate --force

            - name: Install Node dependencies
              run: npm ci

            - name: Generate Wayfinder types
              run: npm run build

            - name: Upload Wayfinder artifact
              uses: actions/upload-artifact@v4
              with:
                  name: wayfinder
                  path: ${{ env.SOURCE_WAYFINDER_PATH }}
                  retention-days: 30

            - name: Checkout target repo
              uses: actions/checkout@v4
              with:
                  repository: ${{ env.TARGET_REPO }}
                  token: ${{ secrets.WAYFINDER_SYNC_PAT }}
                  path: target-repo

            - name: Check for Wayfinder changes
              id: check-changes
              run: |
                  # Copy wayfinder files to target repo
                  rm -rf target-repo/${{ env.TARGET_WAYFINDER_PATH }}
                  mkdir -p target-repo/$(dirname ${{ env.TARGET_WAYFINDER_PATH }})
                  cp -r ${{ env.SOURCE_WAYFINDER_PATH }} target-repo/${{ env.TARGET_WAYFINDER_PATH }}

                  # Check if there are any changes
                  cd target-repo
                  git add -A
                  if git diff --cached --quiet; then
                    echo "has_changes=false" >> $GITHUB_OUTPUT
                  else
                    echo "has_changes=true" >> $GITHUB_OUTPUT
                  fi

            - name: Create Pull Request
              if: steps.check-changes.outputs.has_changes == 'true'
              uses: peter-evans/create-pull-request@v6
              with:
                  token: ${{ secrets.WAYFINDER_SYNC_PAT }}
                  path: target-repo
                  commit-message: "chore: sync wayfinder types from API"
                  title: "chore: Sync Wayfinder types from API"
                  body: |
                      This PR was automatically generated to sync Wayfinder types from the ${{ github.repository }} repository.

                      **Triggered by:** ${{ github.event.head_commit.message }}
                      **Commit:** ${{ github.repository }}@${{ github.sha }}
                  branch: sync-wayfinder-${{ github.run_number }}
                  base: main
                  delete-branch: true
```

## Contributing

Thank you for considering contributing to Laravel Wayfinder! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

Please review [our security policy](https://github.com/laravel/wayfinder/security/policy) on how to report security vulnerabilities.

## License

Laravel Wayfinder is open-sourced software licensed under the [MIT license](LICENSE.md).
