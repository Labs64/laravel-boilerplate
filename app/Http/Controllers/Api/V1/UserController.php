<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use App\Models\Auth\User\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    /** The token's own user; every token may read it. */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('roles'));
    }

    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::with('roles')->orderBy('id')->paginate(25));
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load('roles'));
    }
}
