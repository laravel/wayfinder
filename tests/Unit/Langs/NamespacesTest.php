<?php

namespace Tests\Unit\Langs;

use Laravel\Wayfinder\Langs\TypeScript;
use PHPUnit\Framework\TestCase;

class NamespacesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        TypeScript::reset();
    }

    protected function tearDown(): void
    {
        TypeScript::reset();

        parent::tearDown();
    }

    public function test_a_page_keeps_the_folder_of_the_same_name(): void
    {
        TypeScript::addFqnToNamespaced('Inertia.Pages.Boats.Harbor', 'export type Harbor = { berths: number }');
        TypeScript::addFqnToNamespaced('Inertia.Pages.Boats', 'export type Boats = { total: number }');

        $types = $this->types();

        $this->assertStringContainsString('export type Harbor = { berths: number }', $types);
        $this->assertStringContainsString('export type Boats = { total: number }', $types);
    }

    public function test_a_namespace_reaches_the_root_that_a_neighbour_hides(): void
    {
        TypeScript::addFqnToNamespaced('App.Models.Boat', 'export type Boat = { id: number }');
        TypeScript::addFqnToNamespaced('Inertia.Pages.App.Settings', 'export type Settings = { boat: App.Models.Boat }');
        TypeScript::addFqnToNamespaced('Inertia.Pages.Boats', 'export type Boats = { boats: App.Models.Boat[], kind: "App.Models.Boat" }');
        TypeScript::addFqnToNamespaced('App.Data.Fleet', 'export type Fleet = { boats: App.Models.Boat[] }');

        $types = $this->types();

        $this->assertStringStartsWith('import RootApp = App;', $types);
        $this->assertStringContainsString('export type Settings = { boat: RootApp.Models.Boat }', $types);
        $this->assertStringContainsString('export type Boats = { boats: RootApp.Models.Boat[], kind: "App.Models.Boat" }', $types);
        $this->assertStringContainsString('export type Fleet = { boats: App.Models.Boat[] }', $types);
    }

    public function test_nothing_changes_when_no_root_is_hidden(): void
    {
        TypeScript::addFqnToNamespaced('App.Models.Boat', 'export type Boat = { id: number }');
        TypeScript::addFqnToNamespaced('Inertia.Pages.Boats', 'export type Boats = { boat: App.Models.Boat }');

        $this->assertStringNotContainsString('Root', $this->types());
    }

    protected function types(): string
    {
        return TypeScript::getNamespacedFormatted()->join(PHP_EOL);
    }
}
