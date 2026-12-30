<?php

namespace Tests\Unit\Converters;

use Illuminate\Routing\Route as BaseRoute;
use Laravel\Ranger\Components\JsonApiResponse;
use Laravel\Ranger\Components\Route;
use Laravel\Surveyor\Types\Type;
use Laravel\Wayfinder\Converters\JsonApiData;
use Laravel\Wayfinder\Registry\ResultConverter;
use Laravel\Wayfinder\Registry\TypeScriptConverter;
use PHPUnit\Framework\TestCase;

class JsonApiDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! ResultConverter::getRegistry()->hasConverter(TypeScriptConverter::class)) {
            ResultConverter::register(TypeScriptConverter::class);
        }
    }

    public function test_keys_next_to_the_resource_are_part_of_the_document(): void
    {
        $this->assertSame(
            '{ data: { id: string, type: string, attributes?: { title: string } }[], meta: { total: number } }',
            $this->convert(isCollection: true, additional: ['meta' => Type::array(['total' => Type::int()])]),
        );
    }

    public function test_a_resource_with_relationships_may_include_them(): void
    {
        $type = $this->convert(relationships: ['author' => Type::string()]);

        $this->assertStringContainsString('relationships?: { author: string }', $type);
        $this->assertStringContainsString('included?: { id: string, type: string,', $type);
    }

    public function test_links_may_be_described_by_a_type(): void
    {
        $this->assertStringContainsString('links?: string', $this->convert(links: Type::string()));
    }

    protected function convert(array $relationships = [], mixed $links = [], bool $isCollection = false, array $additional = []): string
    {
        return (new JsonApiData)->convert(
            new JsonApiResponse('App\\Http\\Resources\\BookResource', ['title' => Type::string()], $relationships, $links, [], $isCollection, $additional),
            new Route(new BaseRoute('GET', '/books', fn () => null), collect(), null, null),
        );
    }
}
