<?php

namespace Tests\Unit\Converters;

use Illuminate\Support\Collection;
use Laravel\Ranger\Validation\Rule;
use Laravel\Wayfinder\Converters\FormRequests;
use PHPUnit\Framework\TestCase;

class FormRequestsTest extends TestCase
{
    public function test_infers_array_element_types_from_wildcard_rules(): void
    {
        $converter = new class extends FormRequests
        {
            public function resolve(array $rules): string
            {
                return $this->resolveDefinition($rules);
            }
        };

        $definition = $converter->resolve([
            'tags' => new Collection([new Rule(['Required', []]), new Rule(['Array', []])]),
            'tags.*' => new Collection([new Rule(['String', []])]),
            'scores' => new Collection([new Rule(['Nullable', []]), new Rule(['Array', []])]),
            'scores.*' => new Collection([new Rule(['Nullable', []]), new Rule(['Integer', []])]),
            'meta' => new Collection([new Rule(['Nullable', []]), new Rule(['Array', []])]),
            'meta.keywords' => new Collection([new Rule(['Required', []]), new Rule(['Array', []])]),
            'meta.keywords.*' => new Collection([new Rule(['String', []])]),
            'matrix' => new Collection([new Rule(['Required', []]), new Rule(['Array', []])]),
            'matrix.*' => new Collection([new Rule(['Required', []]), new Rule(['Array', []])]),
            'matrix.*.*' => new Collection([new Rule(['Integer', []])]),
        ]);

        $this->assertStringContainsString('tags: string[];', $definition);
        $this->assertStringContainsString('scores?: (number | null)[] | null;', $definition);
        $this->assertStringContainsString('meta?: unknown[] | null;', $definition);
        $this->assertStringContainsString('"meta.keywords": string[];', $definition);
        $this->assertStringContainsString('matrix: number[][];', $definition);
    }
}
