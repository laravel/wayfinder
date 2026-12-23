<?php

namespace Tests\Unit\Registry;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Container\Container;
use Laravel\Surveyor\Analyzer\ModelAnalyzer;
use Laravel\Surveyor\Types;
use Laravel\Wayfinder\Langs\TypeScript;
use Laravel\Wayfinder\Registry\TypeScriptConverter;
use PHPUnit\Framework\TestCase;

class TypeScriptConverterTest extends TestCase
{
    protected TypeScriptConverter $converter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->converter = new TypeScriptConverter;
    }

    public function test_a_key_named_after_its_type_keeps_its_type(): void
    {
        $array = Types\Type::array(['number' => Types\Type::int(), 'string' => Types\Type::string()]);

        $this->assertSame('{ number: number, string: string }', preg_replace('/\s+/', ' ', $this->converter->convert($array)));
    }

    public function test_a_nullable_union_keeps_its_null_when_a_member_has_one_inside(): void
    {
        $berth = Types\Type::array(['flag' => new Types\UnionType([Types\Type::string(), Types\Type::null(), Types\Type::int()])]);
        $union = (new Types\UnionType([$berth, Types\Type::int()]))->nullable();

        $this->assertSame('{ flag: string | null | number } | number | null', preg_replace('/\s+/', ' ', $this->converter->convert($union)));
    }

    public function test_a_union_inside_an_intersection_is_wrapped(): void
    {
        $type = new Types\IntersectionType([
            new Types\UnionType([Types\Type::array(['a' => Types\Type::string()]), Types\Type::array(['b' => Types\Type::int()])]),
            Types\Type::array(['c' => (new Types\StringType)->nullable()]),
        ]);

        $this->assertSame('({ a: string } | { b: number }) & { c: string | null }', preg_replace('/\s+/', ' ', $this->converter->convert($type)));
    }

    public function test_a_model_loaded_with_some_columns_leaves_out_the_rest(): void
    {
        $analyzer = $this->createStub(ModelAnalyzer::class);
        $analyzer->method('differences')->willReturn(['missing' => ['name', 'sku'], 'extra' => ['label' => Types\Type::string()]]);
        Container::getInstance()->instance(ModelAnalyzer::class, $analyzer);

        $products = Types\Type::arrayShape(Types\Type::int(), (new Types\ClassType(Product::class))->withColumns(['id', 'label']));

        $this->assertSame(
            '(Omit<'.TypeScript::classReference(Product::class).', "name" | "sku"> & { label: string })[]',
            preg_replace('/\s+/', ' ', $this->converter->convert($products)),
        );
    }

    public function test_a_relation_loaded_with_some_columns_replaces_the_whole_one(): void
    {
        $analyzer = $this->createStub(ModelAnalyzer::class);
        $analyzer->method('differences')->willReturnCallback(fn (Types\ClassType $model) => $model->resolved() === Product::class
            ? ['missing' => ['category'], 'extra' => ['category' => (new Types\ClassType(Category::class))->withColumns(['id'])->nullable(), 'reviews_count' => Types\Type::int()]]
            : ['missing' => ['name'], 'extra' => []]);
        Container::getInstance()->instance(ModelAnalyzer::class, $analyzer);

        $product = (new Types\ClassType(Product::class))->withAssigned('category', new Types\ClassType(Category::class));

        $this->assertSame(
            'Omit<'.TypeScript::classReference(Product::class).', "category"> & { category: Omit<'.TypeScript::classReference(Category::class).', "name"> | null, reviews_count: number }',
            preg_replace('/\s+/', ' ', $this->converter->convert($product)),
        );
    }

    public function test_array_shape_with_unknown_key_produces_record_type(): void
    {
        $arrayShape = Types\Type::arrayShape(Types\Type::mixed(), Types\Type::mixed());

        $result = $this->converter->convert($arrayShape);

        $this->assertSame('Record<string, unknown> | []', $result);
    }

    public function test_array_shape_with_number_key_produces_array_type(): void
    {
        $arrayShape = Types\Type::arrayShape(Types\Type::int(), Types\Type::string());

        $result = $this->converter->convert($arrayShape);

        $this->assertSame('string[]', $result);
    }

    public function test_array_shape_with_string_key_produces_record_type(): void
    {
        $arrayShape = Types\Type::arrayShape(Types\Type::string(), Types\Type::int());

        $result = $this->converter->convert($arrayShape);

        $this->assertSame('Record<string, number> | []', $result);
    }

    public function test_array_type_produces_array_type(): void
    {
        $arrayType = Types\Type::array([]);

        $result = $this->converter->convert($arrayType);

        $this->assertSame('unknown[]', $result);
    }

    public function test_a_declared_array_may_be_a_list_or_an_object(): void
    {
        $this->assertSame('unknown[] | Record<string, unknown>', $this->converter->convert(Types\Type::from('array')));
    }

    public function test_an_array_with_either_kind_of_key_may_be_a_list_or_an_object(): void
    {
        $array = Types\Type::arrayShape(Types\Type::union(Types\Type::int(), Types\Type::string()), Types\Type::bool());

        $this->assertSame('boolean[] | Record<string, boolean>', $this->converter->convert($array));
    }

    public function test_a_list_of_nullable_values_keeps_null_inside_the_list(): void
    {
        $array = Types\Type::arrayShape(Types\Type::int(), Types\Type::string()->nullable());

        $this->assertSame('(string | null)[]', $this->converter->convert($array));
    }

    public function test_nullable_arrays_and_unions_keep_null(): void
    {
        $array = Types\Type::arrayShape(Types\Type::string(), Types\Type::int())->nullable();
        $union = Types\Type::union(Types\Type::int(), Types\Type::string())->nullable();

        $this->assertSame('Record<string, number> | [] | null', $this->converter->convert($array));
        $this->assertSame('number | string | null', $this->converter->convert($union));
    }

    public function test_a_shape_that_can_lose_every_key_accepts_an_empty_array(): void
    {
        $filters = Types\Type::array(['sold' => Types\Type::bool()->optional()]);
        $book = Types\Type::array(['id' => Types\Type::int(), 'sold' => Types\Type::bool()->optional()]);

        $this->assertSame('object & { sold?: boolean }', $this->converter->convert($filters));
        $this->assertSame('{ id: number, sold?: boolean }', $this->converter->convert($book));
    }

    public function test_a_shape_with_unknown_keys_is_open(): void
    {
        $book = Types\Type::array(['id' => Types\Type::int()])->withUnknownKeys();

        $this->assertSame('{ id: number, [key: string]: unknown }', $this->converter->convert($book));
    }
}
