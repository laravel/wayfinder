<?php

namespace Tests\Feature;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Route;
use Laravel\Wayfinder\WayfinderServiceProvider;
use Orchestra\Testbench\TestCase;

use function Illuminate\Filesystem\join_paths;

class AbstractRouteBindingTest extends TestCase
{
    private string $tempPath;

    private Filesystem $files;

    protected function getPackageProviders($app): array
    {
        return [WayfinderServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem;
        $this->tempPath = join_paths(sys_get_temp_dir(), 'wayfinder-abstract-binding-'.uniqid());
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->tempPath);

        parent::tearDown();
    }

    public function test_abstract_parameters_resolved_by_explicit_bindings_fall_back_to_generic_types(): void
    {
        // Packages like Statamic Runway type-hint the abstract Model and resolve the concrete one with Route::bind().
        Route::bind('record', fn ($value) => $value);
        Route::get('/records/{record}', fn (Model $record) => $record)->name('records.show');
        Route::get('/records/{record:slug}/edit', fn (Model $record) => $record)->name('records.edit');

        Route::bind('item', fn ($value) => $value);
        Route::get('/items/{item}', fn (AbstractBindingRoutable $item) => $item)->name('items.show');

        $this->generate();

        $records = $this->files->get(join_paths($this->tempPath, 'routes', 'records', 'index.ts'));
        $items = $this->files->get(join_paths($this->tempPath, 'routes', 'items', 'index.ts'));

        $this->assertStringContainsString('export const show = (args: { record: string | number } | [record: string | number ] | string | number,', $records);
        $this->assertStringContainsString('export const edit = (args: { record: string | number | { slug: string | number } }', $records);
        $this->assertStringContainsString('export const show = (args: { item: string | number } | [item: string | number ] | string | number,', $items);
    }

    public function test_a_model_that_fails_to_resolve_still_throws(): void
    {
        Route::get('/broken/{broken}', fn (AbstractBindingBrokenRecord $broken) => $broken)->name('broken.show');

        $this->expectException(BindingResolutionException::class);
        $this->expectExceptionMessage(AbstractBindingMissingService::class);

        $this->generate();
    }

    private function generate(): void
    {
        $this->artisan('wayfinder:generate', [
            '--path' => $this->tempPath,
            '--skip-actions' => true,
            '--skip-database' => true,
        ])->run();
    }
}

interface AbstractBindingRoutable extends UrlRoutable
{
    //
}

interface AbstractBindingMissingService
{
    //
}

class AbstractBindingBrokenRecord extends Model
{
    protected static function booted(): void
    {
        // A genuine app misconfiguration: the model can't boot because a service isn't bound.
        app(AbstractBindingMissingService::class);
    }
}
