<?php

namespace Laravel\Wayfinder\Converters;

use Illuminate\Config\Repository;
use Illuminate\Support\Collection;
use Laravel\Ranger\Components\InertiaResponse;
use Laravel\Ranger\Components\JsonApiResponse;
use Laravel\Ranger\Components\JsonResponse;
use Laravel\Ranger\Components\ResourceResponse;
use Laravel\Ranger\Components\Route;
use Laravel\Ranger\Support\RouteParameter;
use Laravel\Ranger\Support\Verb;
use Laravel\Wayfinder\Langs\TypeScript;
use Laravel\Wayfinder\Langs\TypeScript\Converters\RouteMethod;
use Laravel\Wayfinder\Langs\TypeScript\Import;
use Laravel\Wayfinder\Langs\TypeScript\Imports;
use Laravel\Wayfinder\Results\Result;
use Laravel\Wayfinder\Support\RouteTypes;

use function Illuminate\Filesystem\join_paths;

class Routes extends Converter
{
    protected string $baseDir = 'routes';

    protected array $imports = [];

    protected array $exports = [];

    protected array $content = [];

    /** @var array<string, true> */
    protected array $withResponseType = [];

    protected bool $generateRoutes = true;

    protected bool $generateActions = true;

    protected bool $withForm = true;

    protected bool $withInertiaComponent = false;

    public function __construct(
        protected InertiaData $inertiaDataConverter,
        protected JsonData $jsonDataConverter,
        protected ResourceData $resourceDataConverter,
        protected JsonApiData $jsonApiDataConverter,
        protected FormRequests $formRequestConverter,
        protected Repository $config,
    ) {
        //
    }

    /**
     * @param  Collection<Route>  $routes
     */
    public function convert(Collection $routes): array
    {
        $results = [];

        $this->convertTypes($routes);

        if ($this->generateActions) {
            $controllers = $routes->filter(fn (Route $route) => $route->hasController())
                ->groupBy(fn (Route $route) => $route->dotNamespace());

            $controllers->each($this->writeControllerFile(...));
        }

        if ($this->generateRoutes) {
            $this->writeNamedRoutesFile($routes);
        }

        foreach ($this->content as $path => $content) {
            $resultImports = Imports::create();

            if (isset($this->imports[$path])) {
                foreach ($this->imports[$path]->imports as $imports) {
                    $resultImports->addImports($imports);
                }
            }

            if (isset($this->exports[$path])) {
                $dir = dirname($path);
                $object = TypeScript::object();

                foreach ($this->exports[$path] as $export) {
                    if ($export['safeMethod'] !== $export['originalMethod']) {
                        $object->key($export['originalMethod'])->value($export['safeMethod']);
                    } else {
                        $object->key($export['originalMethod'])->rawKey();
                    }
                }

                $subDirImportNames = collect();

                foreach ($this->exports as $exportPath => $exports) {
                    if ($dir === $this->baseDir || $exportPath === $path || ! str_starts_with($exportPath, $dir)) {
                        continue;
                    }

                    $firstSubDir = str($exportPath)->after($dir)->trim(DIRECTORY_SEPARATOR)->before(DIRECTORY_SEPARATOR)->toString();

                    if ($exportPath !== join_paths($dir, $firstSubDir, 'index.ts')) {
                        continue;
                    }

                    $inFile = in_array($firstSubDir, array_column($this->exports[$path], 'originalMethod'));

                    $resultImports->addDefault($this->subDirImportPath($firstSubDir), $safeFirstSubDirMethod = TypeScript::safeMethod($firstSubDir, 'Method'), safe: $inFile);

                    $subDirImportNames->push($safeFirstSubDirMethod);

                    $keyValue = $object->key($safeFirstSubDirMethod);

                    if ($inFile) {
                        $keyValue->value(sprintf('Object.assign(%s, %s)', $safeFirstSubDirMethod, $resultImports->get($safeFirstSubDirMethod)));
                    } else {
                        $keyValue->rawKey();
                    }
                }

                $defaultExportedVarName = TypeScript::uniqueNamespace(
                    TypeScript::safeMethod(
                        str($path)
                            ->beforeLast(DIRECTORY_SEPARATOR)
                            ->afterLast(DIRECTORY_SEPARATOR)
                            ->toString(),
                        'Object',
                    ),
                    [
                        ...$subDirImportNames->toArray(),
                        ...$this->declaredNames($content),
                    ],
                );

                $content[] = '';
                $content[] = (string) TypeScript::constant($defaultExportedVarName, $object);
                $content[] = '';
                $content[] = (string) TypeScript::block($defaultExportedVarName)->exportDefault();
            }

            $results[] = new Result($path, implode(PHP_EOL, $content), $resultImports);
        }

        return $results;
    }

    /**
     * Route functions point at these types, so they have to be known first.
     *
     * @param  Collection<Route>  $routes
     */
    protected function convertTypes(Collection $routes): void
    {
        $routes->filter(fn (Route $route) => RouteTypes::namespace($route) !== null)
            ->unique(fn (Route $route) => RouteTypes::namespace($route))
            ->each(function (Route $route) {
                $responseTypes = [];

                foreach ($route->possibleResponses() as $response) {
                    $responseTypes[] = match (true) {
                        $response instanceof InertiaResponse => $this->inertiaDataConverter->convert($response, $route),
                        $response instanceof JsonResponse => $this->jsonDataConverter->convert($response, $route),
                        $response instanceof ResourceResponse => $this->resourceDataConverter->convert($response, $route),
                        $response instanceof JsonApiResponse => $this->jsonApiDataConverter->convert($response, $route),
                        default => null,
                    };
                }

                $responseTypes = array_filter($responseTypes);

                if (count($responseTypes) > 0) {
                    $this->withResponseType[RouteTypes::namespace($route)] = true;

                    RouteTypes::reference(
                        TypeScript::addFqnToNamespaced(
                            RouteTypes::namespace($route).'\\Response',
                            TypeScript::type('Response', implode(' | ', $responseTypes))->export(),
                        ),
                        $route,
                    );
                }

                $this->formRequestConverter->add($route->requestValidator(), $route);
            });

        $this->formRequestConverter->convert();
    }

    protected function typeScriptNamespace(string $namespace): string
    {
        return collect(explode('\\', ltrim($namespace, '\\')))
            ->map(fn (string $segment) => TypeScript::safeMethod($segment, '_'))
            ->implode('.');
    }

    /**
     * @return array{requestType: string, responseType: string}
     */
    protected function typesFor(Route $route, string $path): array
    {
        $namespace = RouteTypes::namespace($route);

        if ($namespace === null) {
            return ['requestType' => 'unknown', 'responseType' => 'unknown'];
        }

        // An inline import can't clash with a name the file declares itself.
        $types = sprintf('import("%s").%s', Import::relativePathFromFile($path, 'types'), $this->typeScriptNamespace($namespace));

        return [
            'requestType' => $types.'.Request',
            'responseType' => isset($this->withResponseType[$namespace]) ? $types.'.Response' : 'unknown',
        ];
    }

    public function withForm(bool $withForm): void
    {
        $this->withForm = $withForm;
    }

    public function generateFormVariants(): bool
    {
        return $this->withForm;
    }

    public function withInertiaComponent(bool $withInertiaComponent): void
    {
        $this->withInertiaComponent = $withInertiaComponent;
    }

    public function generateRoutes(bool $generateRoutes): void
    {
        $this->generateRoutes = $generateRoutes;
    }

    public function generateActions(bool $generateActions): void
    {
        $this->generateActions = $generateActions;
    }

    protected function writeNamedRoutesFile(Collection $routes): void
    {
        $routes
            ->filter(fn (Route $route) => $route->name())
            ->groupBy(fn (Route $route) => str_contains($route->name(), '.') ? str($route->name())->beforeLast('.')->toString() : '')
            ->each($this->writeNamedFile(...));
    }

    protected function declaredNames(array $content): array
    {
        preg_match_all('/^(?:export\s+)?const\s+([A-Za-z_$][\w$]*)/m', implode(PHP_EOL, $content), $matches);

        return $matches[1];
    }

    /**
     * A subdirectory named "index" holds its barrel at "index/index.ts", but
     * every resolver prefers the sibling "index.ts" for "./index", so it has
     * to be named in full or the barrel silently imports itself.
     */
    protected function subDirImportPath(string $subDir): string
    {
        return $subDir === 'index' ? './index/index' : './'.$subDir;
    }

    protected function writeNamedFile(Collection $routes, string $namespace): void
    {
        $path = join_paths($this->baseDir, str_replace('.', DIRECTORY_SEPARATOR, $namespace), 'index').'.ts';

        $this->appendCommonImports($routes, $path);

        $routes->map(fn (Route $route) => $this->writeNamedMethodExport($route, $path));
    }

    protected function writeControllerFile(Collection $routes, string $namespace): void
    {
        $path = str_replace('.', DIRECTORY_SEPARATOR, $namespace).'.ts';

        $this->appendCommonImports($routes, $path);

        $results = $routes->groupBy(fn (Route $route) => $route->method())->map(
            fn ($methodRoutes) => ($methodRoutes->count() === 1)
                ? $this->writeControllerMethodExport($methodRoutes->first(), $path)
                : $this->writeMultiRouteControllerMethodExport($methodRoutes, $path),
        );

        $hasInvokable = $routes->first(fn (Route $route) => $route->hasInvokableController());

        $exports = [];

        $lastNamespace = last(explode('.', $namespace));

        if ($hasInvokable) {
            foreach ($results as $result) {
                foreach ($result->computedMethods() as $method => $name) {
                    if ($method !== '__invoke') {
                        $exports[] = "{$lastNamespace}.{$method} = {$name}";
                    }
                }
            }
        } else {
            $object = TypeScript::object();

            foreach ($results as $result) {
                foreach ($result->computedMethods() as $method => $name) {
                    $object->key($method)->value($name);
                }
            }

            $exports[] = TypeScript::constant($lastNamespace, $object);
        }

        $exports[] = TypeScript::block($lastNamespace)->exportDefault();

        $this->appendContent($path, PHP_EOL.implode(PHP_EOL.PHP_EOL, $exports));
    }

    protected function appendContent($path, $content): void
    {
        $this->content[$path] ??= [];

        if (! in_array($content, $this->content[$path])) {
            $this->content[$path][] = $content;
        }
    }

    protected function writeControllerMethodExport(Route $route, string $path): RouteMethod
    {
        $method = new RouteMethod($route, $this->generateFormVariants(), $this->withInertiaComponent, ...$this->typesFor($route, $path));

        $this->appendContent($path, $method->controllerMethod());

        return $method;
    }

    protected function writeNamedMethodExport(Route $route, string $path): RouteMethod
    {
        $method = new RouteMethod($route, $this->generateFormVariants(), $this->withInertiaComponent, true, ...$this->typesFor($route, $path));

        $this->appendContent($path, $method->controllerMethod());

        $this->exports[$path] ??= [];

        foreach ($method->computedMethods() as $routeMethod => $name) {
            $this->exports[$path][] = [
                'originalMethod' => $routeMethod === '__invoke' ? $name : $routeMethod,
                'safeMethod' => $name,
            ];
        }

        return $method;
    }

    protected function writeMultiRouteControllerMethodExport(Collection $routes, string $path): RouteMethod
    {
        $types = $this->typesFor($routes->first(), $path);

        $method = new RouteMethod(
            route: $routes->first(),
            withForm: $this->generateFormVariants(),
            withInertiaComponent: $this->withInertiaComponent,
            relatedRoutes: $routes->all(),
            requestType: $types['requestType'],
            responseType: $types['responseType'],
        );

        $this->appendContent($path, $method->controllerMethod());

        return $method;
    }

    protected function appendCommonImports(Collection $routes, string $path): void
    {
        $pathKey = Import::relativePathFromFile($path, 'index');

        $this->imports[$path] ??= new Imports;

        $this->imports[$path]->add($pathKey, 'applyUrlBase');
        $this->imports[$path]->add($pathKey, 'queryParams');
        $this->imports[$path]->addType($pathKey, 'RouteQueryOptions');
        $this->imports[$path]->addType($pathKey, 'RouteDefinition');

        if ($this->generateFormVariants()) {
            $this->imports[$path]->addType($pathKey, 'RouteFormDefinition');

            if ($routes->first(fn (Route $route) => $route->verbs()->first(fn (Verb $verb) => $verb->formSafe !== $verb->actual))) {
                $this->imports[$path]->add($pathKey, 'formSafeOptions');
            }
        }

        if ($routes->first(fn (Route $route) => $route->parameters()->first(fn (RouteParameter $parameter) => $parameter->optional))) {
            $this->imports[$path]->add($pathKey, 'validateParameters');
        }

        if ($routes->first(fn (Route $route) => $route->parameters()->isNotEmpty())) {
            $this->imports[$path]->add($pathKey, 'applyUrlDefaults');
        }

        if ($routes->first(fn (Route $route) => $route->parameters()->first(fn (RouteParameter $parameter) => RouteMethod::isChecked($parameter)))) {
            $this->imports[$path]->add($pathKey, 'requireParameter');
        }
    }
}
