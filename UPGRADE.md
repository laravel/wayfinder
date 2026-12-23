# Upgrade Guide

- [Upgrading To 1.0 From 0.1](#upgrading-to-10-from-01)
- [Upgrading To 1.0 From `next`](#upgrading-to-10-from-next)

## Upgrading To 1.0 From 0.1

Wayfinder 1.0 writes everything into one folder, `resources/js/wayfinder`, and types much more than routes: form requests, models, enums, Inertia pages, broadcast events and environment variables. The functions you call stay the same. What changes is where you import them from.

Work through these steps in order.

### 1. Update the packages

```bash
composer require laravel/wayfinder:^1.0 --with-all-dependencies
npm install @laravel/vite-plugin-wayfinder@latest
```

### 2. Delete the old files

```bash
rm -rf resources/js/actions resources/js/routes resources/js/wayfinder
```

If you committed any of these folders, ignore `resources/js/wayfinder` in `.gitignore` instead. You can also remove the entries for `actions` and `routes`.

### 3. Change the imports

| Before                | After                          |
| --------------------- | ------------------------------ |
| `@/actions/App/...`   | `@/wayfinder/App/...`          |
| `@/routes`            | `@/wayfinder/routes`           |
| `@/routes/posts`      | `@/wayfinder/routes/posts`     |
| `@/wayfinder`         | No change                      |

A method named after a reserved word, such as `delete` or `export`, now has one name on its controller's default export instead of two: change `PostController.deleteMethod` to `PostController.delete`. Importing `deleteMethod` by name still works.

If you passed `--path` before, the command now writes straight into that folder, without an `actions` or `wayfinder` folder inside it.

### 4. Update the Vite plugin

Remove the `actions`, `routes`, `formVariants` and `skipDatabase` options. Set `patterns` too, because models, enums and events now change the output as well:

```ts
wayfinder({
    patterns: ["routes/**/*.php", "app/**/*.php"],
});
```

### 5. Update the command options

These options do nothing now, apart from printing a warning. Each has a value in `config/wayfinder.php`, which you can publish with `php artisan vendor:publish --tag=wayfinder-config`:

| Before            | After                                                      |
| ----------------- | ---------------------------------------------------------- |
| `--skip-actions`  | `'actions' => false` under `generate.route`                |
| `--skip-routes`   | `'named' => false` under `generate.route`                  |
| `--with-form`     | On by default: `'form_variant'` under `generate.route`     |
| `--skip-database` | Not needed: without a database, the columns come from your migrations |

### 6. Check your `sharedPageProps`

Wayfinder now writes `inertia-config.d.ts`, which tells Inertia the type of your shared data. If your app declares `sharedPageProps` itself, the two clash. The starter kits do this in `resources/js/types/global.d.ts`. Choose one:

- **Keep yours.** Publish the config file and set `generate.inertia.config` to `false`.
- **Use Wayfinder's.** Delete the `declare module '@inertiajs/core'` block that has `sharedPageProps` in it. The generated types can be stricter than yours. For example, `auth.user` is `null` on pages a guest can see.

### 7. Generate and check

```bash
php artisan wayfinder:generate
```

Then run your type check and your build.

### Good to know

- The command exits with an error when part of it fails. It still writes the rest, and names what is missing. If your build ignored the exit code before, look at it now.
- Models get their columns from the database, or from your migrations when it can't be reached. If neither says what a table has, the command names the model and leaves its type open.
- If `APP_URL` has a port, routes with their own domain now include it, as Laravel's `route()` does: `//example.test:8001/...`.
- Leaving out a required route parameter now throws an error instead of building a broken URL.
- An enum without values uses its case names, the way Laravel sends them.
- Commit your lock files: a minor release can make a type more precise, which can turn up new type errors.

## Upgrading To 1.0 From `next`

If you installed `laravel/wayfinder:dev-next`, your files, imports and Vite plugin stay as they are. Some generated types change, mostly because they now match what Laravel really sends.

### 1. Update the package

```bash
composer require laravel/wayfinder:^1.0 --with-all-dependencies
```

If your `composer.json` also lists `laravel/ranger` or `laravel/surveyor`, remove them or allow `^0.6.2` and `^0.4.4`.

### 2. Update the config file

If you published `config/wayfinder.php`, remove the `format` section. Wayfinder no longer runs Biome, so run your own formatter if you want one.

There is one new option, `generate.inertia.config`. Set it to `false` if your app declares `sharedPageProps` itself and you want to keep that. It's `true` when it's missing.

### 3. Generate and check

```bash
php artisan wayfinder:generate --fresh
```

Then run your type check. These are the changes most likely to show up:

| What | Before | Now |
| --- | --- | --- |
| A resource in Inertia props | `users: { id: number }[]` | `users: { data: { id: number }[] }`, as Inertia sends it. Resources with wrapping turned off stay the same. |
| An enum without values | `0 \| 1` | `"Draft" \| "Published"`, in the constants too |
| Dotted validation rules | `"tags.*"?: string` | `tags?: string[]` |
| A boolean column without a cast, on MySQL or SQLite | `boolean` | `number`, as the database sends it. Add a `boolean` cast to get `boolean`. |
| A `VITE_` variable | `number` or `null` for some values | Always `string`, as Vite sends it |
| A plain `array` | `unknown[]` | `unknown[] \| Record<string, unknown>` |
| An array with string keys | `Record<string, T>` | `Record<string, T> \| []`, because PHP sends an empty one as `[]` |
| A many-to-many relation | `tags?: Tag[]` | `tags?: (Tag & { pivot: { post_id: number, tag_id: number } })[]` |
| A model queried with some columns, such as `->get(['id', 'name'])` | `Product[]` | `Omit<Product, "sku" \| "price">[]`, without the columns left out |
| A relation loaded with some columns, such as `with('owner:id,name')` | The whole model, or missing | `Omit<Product, "owner"> & { owner: Omit<User, "email"> }`, and no longer optional |
| `withCount('reviews')`, `withExists()` and the like | Missing | `Product & { reviews_count: number }` |
| A prop that is `Inertia::optional()` in one branch only | Required | Optional |
| An attribute assigned to a model, such as `$product->is_new = true` | Missing | `Product & { is_new: boolean }` |
| An accessor outside `$appends` | Required | Optional |
| A property that is only documented, such as `posts_count` | Required | Optional, unless the table can't be read |
| A field with only an `exists` or `unique` rule | `string` | `string \| number` |
| A model whose table can't be read | Only the known keys | The known keys, and any other as `unknown` |

If code of yours works around one of these, such as a cast, you can remove it.

### Good to know

- The command now exits with an error when part of it fails. It still writes the rest, and names what is missing.
- A route parameter bound to an enum only accepts that enum's values.
- When a URL default depends on the request, set it with `setUrlDefaults()`. Building the URL without it now throws an error.
- An abstract broadcast event no longer gets a type, because Laravel never sends one.
