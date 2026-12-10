<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateAdminRequest;
use App\Http\Resources\ApiResource;
use App\Http\Resources\UserListResource;
use App\Models\User;
use App\Services\CompanyDatabaseService;
use App\Services\DatabaseProxyService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller {
    public function __construct(
        private UserService $userService,
        private DatabaseProxyService $databaseProxyService,
        private CompanyDatabaseService $companyDatabaseService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection {
        $users = $this->userService->list();

        return UserListResource::collection($users);
    }

    public function store(CreateAdminRequest $request): ApiResource {
        $user = $this->userService->create($request->only(['name', 'password', 'email']));
        // Optionally assign roles provided by frontend (if any)
        $roles = (array) $request->input('roles', []);
        if ($roles !== []) {
            $user->syncRoles($roles);
        }
        $companyDatabase = $this->companyDatabaseService->findByCompanyId($user->company_id);
        $databaseProxyData = [
            'email' => $user->email,
            'fk_company_id' => $user->company_id,
            'fk_company_database_id' => $companyDatabase->id,
        ];
        $this->databaseProxyService->create($databaseProxyData);

        return ApiResource::make($user->toArray());
    }

    public function show(User $user): ApiResource {
        return new ApiResource($this->userService->get($user->id));
    }

    public function destroy(User $user): ApiResource {
        $this->userService->delete($user);

        return ApiResource::make(['message' => 'User deleted']);
    }

    public function update(User $user, Request $request): ApiResource {
        // Update user basic info
        $this->userService->update($user, $request->only(['name', 'password']));

        // Handle role assignment if provided
        if ($request->has('roles')) {
            $roles = (array) $request->input('roles', []);

            // Validate each role assignment permission
            foreach ($roles as $roleName) {
                if (!$request->user()->can('assignRole', [User::class, $roleName])) {
                    abort(403, "You don't have permission to assign the role: {$roleName}");
                }
            }

            if ($user->hasRole('owner') && !in_array('owner', $roles, true) && User::role('owner')->count() === 1) {
                abort(403, 'The company must keep at least one owner.');
            }

            // Ensure user has at least one role
            if ($roles !== []) {
                $user->syncRoles($roles);
            }
        }

        return new ApiResource($user->fresh());
    }
}
