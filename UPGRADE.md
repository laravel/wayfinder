# Upgrade Guide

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
| `--skip-database` | Not needed: without a database, everything but the columns still comes out |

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
- Models get their columns from the database. When it can't be reached, the command says so and leaves those types open.
- Leaving out a required route parameter now throws an error instead of building a broken URL.
- An enum without values uses its case names, the way Laravel sends them.
- Commit your lock files: a minor release can make a type more precise, which can turn up new type errors.
