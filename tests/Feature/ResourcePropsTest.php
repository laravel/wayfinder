<?php

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Surveyor\Types\ArrayType;
use Laravel\Surveyor\Types\CallableType;
use Laravel\Surveyor\Types\Entities\ResourceResponse;
use Laravel\Surveyor\Types\Type;
use Laravel\Wayfinder\Registry\ResultConverter;
use Laravel\Wayfinder\Registry\TypeScriptConverter;
use Laravel\Wayfinder\Support\ResourceProps;

it('nests resources the way Inertia sends them', function () {
    $user = (new User)->forceFill(['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.com']);
    $request = Request::create('/');
    $request->headers->set('X-Inertia', 'true');
    app()->instance('request', $request);

    $sent = Inertia::render('Page', [
        'one' => new UserResource($user),
        'nested' => ['many' => UserResource::collection([$user])],
        'closure' => fn () => new UserResource($user),
        'resolved' => (new UserResource($user))->resolve(),
    ])->toResponse($request)->getData(true)['props'];

    $resource = fn (bool $isCollection) => new ResourceResponse(UserResource::class, new ArrayType(['id' => Type::int()]), $isCollection);

    $typed = ResourceProps::wrap(new ArrayType([
        'one' => $resource(false),
        'nested' => new ArrayType(['many' => $resource(true)]),
        'closure' => new CallableType([], $resource(false)),
        'resolved' => $resource(false)->payload(),
    ]));

    expect(array_keys($sent['one']))->toBe($typed->value['one']->keys());
    expect(array_keys($sent['nested']['many']))->toBe($typed->value['nested']->value['many']->keys());
    expect(array_keys($sent['closure']))->toBe($typed->value['closure']->returnType->keys());
    expect($sent['resolved'])->toHaveKey('id');
    expect($typed->value['resolved']->keys())->toBe(['id']);
});

it('keeps null on a resource that may be missing', function () {
    ResultConverter::register(TypeScriptConverter::class);

    $resource = new ResourceResponse(UserResource::class, new ArrayType(['id' => Type::int()]), false);

    expect((new TypeScriptConverter)->convert((clone $resource)->nullable()))->toEndWith('| null')
        ->and((new TypeScriptConverter)->convert($resource))->not->toContain('null');
});
