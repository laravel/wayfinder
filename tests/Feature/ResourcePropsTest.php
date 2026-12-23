<?php

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Surveyor\Types\ArrayType;
use Laravel\Surveyor\Types\Entities\ResourceResponse;
use Laravel\Surveyor\Types\Type;
use Laravel\Wayfinder\Support\ResourceProps;

it('nests resources the way Inertia sends them', function () {
    $user = (new User)->forceFill(['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.com']);
    $request = Request::create('/');
    $request->headers->set('X-Inertia', 'true');
    app()->instance('request', $request);

    $sent = Inertia::render('Page', [
        'one' => new UserResource($user),
        'nested' => ['many' => UserResource::collection([$user])],
        'resolved' => (new UserResource($user))->resolve(),
    ])->toResponse($request)->getData(true)['props'];

    $resource = fn (bool $isCollection) => new ResourceResponse(UserResource::class, new ArrayType(['id' => Type::int()]), $isCollection);

    $typed = ResourceProps::wrap(new ArrayType([
        'one' => $resource(false),
        'nested' => new ArrayType(['many' => $resource(true)]),
        'resolved' => $resource(false)->payload(),
    ]));

    expect(array_keys($sent['one']))->toBe($typed->value['one']->keys());
    expect(array_keys($sent['nested']['many']))->toBe($typed->value['nested']->value['many']->keys());
    expect($sent['resolved'])->toHaveKey('id');
    expect($typed->value['resolved']->keys())->toBe(['id']);
});
