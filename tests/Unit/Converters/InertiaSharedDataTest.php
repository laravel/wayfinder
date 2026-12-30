<?php

namespace Tests\Unit\Converters;

use App\Models\Product;
use Laravel\Ranger\Components\InertiaSharedData as SharedData;
use Laravel\Surveyor\Types\ArrayType;
use Laravel\Surveyor\Types\ClassType;
use Laravel\Surveyor\Types\Type;
use Laravel\Wayfinder\Converters\InertiaSharedData;
use Laravel\Wayfinder\Langs\TypeScript;
use Laravel\Wayfinder\Registry\ResultConverter;
use Laravel\Wayfinder\Registry\TypeScriptConverter;
use PHPUnit\Framework\TestCase;

class InertiaSharedDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! ResultConverter::getRegistry()->hasConverter(TypeScriptConverter::class)) {
            ResultConverter::register(TypeScriptConverter::class);
        }
    }

    protected function tearDown(): void
    {
        TypeScript::reset();

        parent::tearDown();
    }

    public function test_the_module_override_can_be_turned_off(): void
    {
        $shared = new SharedData(new ArrayType(['shop' => Type::string()]));
        $converter = new InertiaSharedData;

        $this->assertCount(1, $converter->convert($shared));

        $converter->withModuleOverride(false);

        $this->assertSame([], $converter->convert($shared));
    }

    public function test_the_module_override_imports_only_what_its_types_refer_to(): void
    {
        $shared = new SharedData(new ArrayType(['Feature.Flags' => Type::bool()]));
        $withClass = new SharedData(new ArrayType(['shop' => new ClassType(Product::class)]));

        $this->assertStringNotContainsString("from './types'", str_replace('"', "'", (new InertiaSharedData)->convert($shared)[0]->content()));
        $this->assertStringContainsString("import { App } from './types'", str_replace('"', "'", (new InertiaSharedData)->convert($withClass)[0]->content()));
    }
}
