<?php

namespace Tests\Unit\Converters;

use Laravel\Ranger\Components\Model;
use Laravel\Surveyor\Types\Type;
use Laravel\Wayfinder\Converters\Models;
use Laravel\Wayfinder\Langs\TypeScript;
use Laravel\Wayfinder\Registry\ResultConverter;
use Laravel\Wayfinder\Registry\TypeScriptConverter;
use PHPUnit\Framework\TestCase;

class ModelsTest extends TestCase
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

    public function test_a_relation_and_a_column_that_share_a_snake_cased_name_keep_both_types(): void
    {
        $model = new Model('Library\\Shelf');
        $model->setFilePath('Shelf.php');
        $model->addAttribute('head_keeper', Type::string());
        $model->addRelation('headKeeper', Type::int()->optional());

        (new Models)->convert($model);

        $this->assertMatchesRegularExpression('/\{ head_keeper: (string \| number|number \| string) \}/', TypeScript::getNamespacedFormatted()->join(PHP_EOL));
    }
}
