<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Helpers\ResponseHandler;
use Illuminate\Support\Facades\Validator;

class RoleController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/roles/create",
     *     summary="Create a new role",
     *     description="This endpoint allows a Super Admin to create a new role.",
     *     operationId="createRole",
     *     tags={"Roles"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "guard_name"},
     *             @OA\Property(property="name", type="string", example="editor"),
     *             @OA\Property(property="guard_name", type="string", enum={"api", "web"}, example="api")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Role created successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Role created successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string", example="editor"),
     *                 @OA\Property(property="guard_name", type="string", example="api"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="Only Super Admins can access this.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins can access this.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to create role."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function createRole(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can access this.");
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:roles,name',
                'guard_name' => 'required|string|in:api,web',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $role = Role::create([
                'id' => Str::uuid()->toString(),
                'name' => strtolower(trim($request->name)),
                'guard_name' => strtolower(trim($request->guard_name)),
            ]);

            return ResponseHandler::success("Role created successfully.", $role, 201);
        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to create role.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/roles",
     *     summary="Get all roles (optionally filtered by tenant)",
     *     description="Returns all roles or only roles assigned within a specific tenant.",
     *     operationId="getRoles",
     *     tags={"Roles"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\Parameter(
     *         name="tenant_id",
     *         in="query",
     *         required=false,
     *         description="Filter roles assigned to a tenant",
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Roles retrieved successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Roles retrieved successfully."),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="guard_name", type="string"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time"),
     *                 @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true)
     *             ))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to fetch roles."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function getRoles(Request $request)
    {
        try {
            $tenantId = $request->user()->tenant_id;
            if ($tenantId) {
                $roleIds = UserRoles::where('tenant_uuid', $tenantId)
                    ->distinct('role_id')
                    ->pluck('role_id');

                $roles = Role::whereIn('id', $roleIds)->get();
            } else {
                $roles = Role::all();
            }
            return ResponseHandler::success("Roles retrieved successfully.", $roles);
        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to get roles.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/roles/{roleId}",
     *     summary="Get a role by ID",
     *     description="Retrieves a specific role by its ID. Only Super Admins can access this endpoint.",
     *     operationId="getRoleById",
     *     tags={"Roles"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\Parameter(
     *         name="roleId",
     *         in="path",
     *         required=true,
     *         description="UUID of the role to retrieve",
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Role retrieved successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Role retrieved successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="guard_name", type="string"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time"),
     *                 @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true)
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized access",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins can access this.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=404,
     *         description="Role not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Role not found.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to get role."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function getRoleById(Request $request, string $roleId)
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can access this.");
            }

            // Validate UUID format
            if (!preg_match('/^[0-9a-fA-F\-]{36}$/', $roleId)) {
                return ResponseHandler::validationError([
                    'role_id' => ['The provided role ID must be a valid UUID.']
                ]);
            }

            $role = Role::where('id', $roleId)->first();

            if (!$role) {
                return ResponseHandler::notFound("Role not found.");
            }

            return ResponseHandler::success("Role retrieved successfully.", $role);

        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to get role.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/roles/assign",
     *     summary="Assign a role to a user within a tenant",
     *     description="Super Admin or Tenant Admins can assign roles to users scoped to a tenant.",
     *     operationId="assignRoleToUser",
     *     tags={"Roles"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id", "role_id", "tenant_id"},
     *             @OA\Property(property="user_id", type="string", format="uuid", example="uuid-of-user"),
     *             @OA\Property(property="role_id", type="string", format="uuid", example="uuid-of-role"),
     *             @OA\Property(property="tenant_id", type="string", format="uuid", example="uuid-of-tenant")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Role assigned successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Role assigned successfully.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized access",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins or Tenant Admins can assign roles.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to assign role."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function assignRole(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return ResponseHandler::forbidden("Unauthorized. Valid authentication required.");
            }

            $validator = Validator::make($request->all(), [
                'user_id' => 'required|uuid|exists:users,id',
                'role_id' => 'required|uuid|exists:roles,id',
                'tenant_id' => 'required|uuid|exists:tenants,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $isSuperAdmin = $user->isSuperAdmin();
            $isTenantAdmin = $user->isTenantAdmin($request->tenant_id);

            if (!$isSuperAdmin && !$isTenantAdmin) {
                return ResponseHandler::forbidden("Unauthorized. Only Super Admins or Tenant Admins can perform this action.");
            }

            $alreadyAssigned = UserRoles::where([
                'model_id' => $request->user_id,
                'role_id' => $request->role_id,
                'tenant_uuid' => $request->tenant_id,
                'model_type' => User::class,
            ])->exists();

            if ($alreadyAssigned) {
                return ResponseHandler::error("User already has this role in the specified tenant.");
            }

            UserRoles::create([
                'model_id' => $request->user_id,
                'role_id' => $request->role_id,
                'tenant_uuid' => $request->tenant_id,
                'model_type' => User::class,
            ]);

            return ResponseHandler::success("Role assigned successfully.");
        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to assign role.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/roles/revoke",
     *     summary="Revoke a role from a user within a tenant",
     *     description="This endpoint allows Super Admins or Tenant Admins to revoke a specific role from a user in a given tenant.",
     *     operationId="revokeRole",
     *     tags={"Roles"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id", "role_id", "tenant_id"},
     *             @OA\Property(property="user_id", type="string", format="uuid", example="8ce7e6a7-395f-46cf-b41a-c79c3a335d1f"),
     *             @OA\Property(property="role_id", type="string", format="uuid", example="06d61b80-5630-454f-924c-3ebf519f7937"),
     *             @OA\Property(property="tenant_id", type="string", format="uuid", example="356bc8f7-46c2-457b-856d-e0f715d2c005")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Role revoked successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Role revoked successfully."),
     *             @OA\Property(property="data", type="object", nullable=true)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized access.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins or Tenant Admins can perform this action.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Validation error.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to revoke role."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function revokeRole(Request $request)
    {
        try {
            $authUser = $request->user();

            if (!$authUser) {
                return ResponseHandler::forbidden("Unauthorized. Valid authentication required.");
            }

            $validator = Validator::make($request->all(), [
                'user_id' => 'required|uuid|exists:users,id',
                'role_id' => 'required|uuid|exists:roles,id',
                'tenant_id' => 'required|uuid|exists:tenants,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            if (!$authUser->isSuperAdmin() && !$authUser->isTenantAdmin($request->tenant_id)) {
                return ResponseHandler::forbidden("Unauthorized. Only Super Admins or Tenant Admins can perform this action.");
            }

            $assignment = UserRoles::where('model_id', $request->user_id)
                ->where('role_id', $request->role_id)
                ->where('tenant_uuid', $request->tenant_id)
                ->where('model_type', User::class)
                ->first();

            if (!$assignment) {
                return ResponseHandler::error("Role assignment not found for this user in the specified tenant.");
            }

            $assignment->delete();

            return ResponseHandler::success("Role revoked successfully.");
        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to revoke role.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/roles/delete",
     *     summary="Soft delete a role",
     *     description="Allows Super Admins to soft delete a role using its ID.",
     *     operationId="softDeleteRole",
     *     tags={"Roles"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"role_id"},
     *             @OA\Property(property="role_id", type="string", format="uuid", example="e6a9f26e-01e3-11f0-bac0-9e24d7cb74e1")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Role removed successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Role removed successfully.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="Only Super Admins can perform this action.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Only Super Admins can perform this action.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=404,
     *         description="Role not found.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Role not found.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Failed to get role.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to get role."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function softDeleteRole(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can access this.");
            }

            $validator = Validator::make($request->all(), [
                'role_id' => 'required|uuid|exists:roles,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $role = Role::find($request->role_id);

            if (!$role) {
                return ResponseHandler::notFound("Role not found.");
            } else {
                $role->delete();
                return ResponseHandler::success("Role deleted successfully.");
            }
        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to revoke role.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/roles/restore",
     *     summary="Restore a soft deleted role",
     *     description="Allows Super Admins to restore a soft deleted role using its ID.",
     *     operationId="restoreRole",
     *     tags={"Roles"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"role_id"},
     *             @OA\Property(property="role_id", type="string", format="uuid", example="e6a9f26e-01e3-11f0-bac0-9e24d7cb74e1")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Role restored successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Role restored successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="guard_name", type="string"),
     *                 @OA\Property(property="created_at", type="string"),
     *                 @OA\Property(property="updated_at", type="string"),
     *                 @OA\Property(property="deleted_at", type="string", nullable=true)
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="Only Super Admins can perform this action.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Only Super Admins can perform this action.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=400,
     *         description="Role is not deleted or does not exist.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This role is not soft deleted or doesn't exist.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Failed to restore role.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to restore role."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */

    public function restoreRole(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can access this.");
            }
            $validator = Validator::make($request->all(), [
                'role_id' => 'required|uuid|exists:roles,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $role = Role::withTrashed()->find($request->role_id);

            if (!$role || !$role->trashed()) {
                return ResponseHandler::error("This role is not soft deleted or doesn't exist.");
            } else {
                $role->restore();
                return ResponseHandler::success("Role restored successfully.", $role);
            }

        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to restore role.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }
}
