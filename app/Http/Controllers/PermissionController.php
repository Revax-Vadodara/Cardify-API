<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Helpers\ResponseHandler;
use Illuminate\Support\Facades\Validator;

class PermissionController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/permissions/create",
     *     summary="Create a new permission",
     *     description="Allows a Super Admin to create a new permission using module and operation. Supports dynamic permissions with conditions.",
     *     operationId="createPermission",
     *     tags={"Permissions"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"module", "operation"},
     *             @OA\Property(property="module", type="string", example="cards"),
     *             @OA\Property(property="operation", type="string", example="create"),
     *             @OA\Property(property="description", type="string", example="Permission to create business cards"),
     *             @OA\Property(property="is_dynamic", type="boolean", example=true),
     *             @OA\Property(property="condition_expression", type="string", nullable=true, example="user.id == resource.owner_id"),
     *             @OA\Property(property="condition_label", type="string", nullable=true, example="User must be the owner of the card")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Permission created successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Permission created successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string", example="cards:create"),
     *                 @OA\Property(property="description", type="string"),
     *                 @OA\Property(property="is_dynamic", type="boolean"),
     *                 @OA\Property(property="condition_expression", type="string", nullable=true),
     *                 @OA\Property(property="condition_label", type="string", nullable=true),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized. Only Super Admins can create permissions.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Only Super Admins can create permissions.")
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
     *             @OA\Property(property="message", type="string", example="Failed to create permission."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function createPermission(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::forbidden("Only Super Admins can create permissions.");
            }

            $validator = Validator::make($request->all(), [
                'module' => 'required|string|max:100',
                'operation' => 'required|string|max:100',
                'description' => 'nullable|string|max:1000',
                'is_dynamic' => 'sometimes|boolean',
                'condition_expression' => 'nullable|string',
                'condition_label' => 'nullable|string|max:255'
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $name = strtolower(trim($request->module)) . ':' . strtolower(trim($request->operation));

            if (Permission::where('name', $name)->exists()) {
                return ResponseHandler::error("Permission already exists.");
            }

            // Always use guard_name = 'api' to match your roles
            $permission = Permission::create([
                'id' => Str::uuid()->toString(),
                'name' => $name,
                'description' => $request->description,
                'guard_name' => 'api',
                'is_dynamic' => $request->boolean('is_dynamic', false),
                'condition_expression' => $request->condition_expression,
                'condition_label' => $request->condition_label
            ]);

            return ResponseHandler::success("Permission created successfully.", $permission, 201);

        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to create permission.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/permissions",
     *     summary="Get all available permissions",
     *     description="Retrieves a list of all available permissions in the system (e.g., create_card, edit_card, manage_users, etc.). Supports optional pagination.",
     *     operationId="getPermissions",
     *     tags={"Permissions"},
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number for pagination",
     *         required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Number of items per page",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Permissions retrieved successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Permissions retrieved successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="permissions", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="string", format="uuid", example="abc123"),
     *                         @OA\Property(property="name", type="string", example="create_card"),
     *                         @OA\Property(property="description", type="string", example="Can create business cards")
     *                     )
     *                 ),
     *                 @OA\Property(property="pagination", type="object",
     *                     @OA\Property(property="current_page", type="integer", example=1),
     *                     @OA\Property(property="per_page", type="integer", example=10),
     *                     @OA\Property(property="total", type="integer", example=100)
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error while retrieving permissions.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to get permissions."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function getPermissions(Request $request): JsonResponse
    {
        try {
            $page = $request->query('page');
            $limit = $request->query('limit');

            if ($page || $limit) {
                $limit = $limit ?: 10;
                $permissions = Permission::select('id', 'name', 'description')->paginate($limit);

                return ResponseHandler::success("Permissions retrieved successfully.", [
                    'permissions' => $permissions->items(),
                    'pagination' => [
                        'current_page' => $permissions->currentPage(),
                        'per_page' => $permissions->perPage(),
                        'total' => $permissions->total(),
                    ]
                ]);
            } else {
                $permissions = Permission::select('id', 'name', 'description')->get();
                return ResponseHandler::success("Permissions retrieved successfully.", $permissions);
            }
        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to get permissions.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/permissions/assign",
     *     summary="Assign one or more permissions to a role",
     *     description="Assign one or more permissions to a role if they are not already assigned. Only Super Admins are allowed to perform this action.",
     *     operationId="assignPermission",
     *     tags={"Permissions"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"role_id", "permission_id"},
     *             @OA\Property(
     *                 property="role_id",
     *                 type="string",
     *                 format="uuid",
     *                 example="c2d9ff1a-8851-4d3b-8a81-74cde9b8c123"
     *             ),
     *             @OA\Property(
     *                 property="permission_id",
     *                 type="array",
     *                 @OA\Items(
     *                     type="string",
     *                     format="uuid",
     *                     example="b606bbb9-bc24-4ac6-8918-5f394f719320"
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Permissions assigned successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Permissions assigned successfully.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized. Only Super Admins can perform this action.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins can perform this action.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to assign permissions."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function assignPermission(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user) {
            return ResponseHandler::unauthorized("Unauthorized. Valid authentication required.");
        }

        if (!$user->isSuperAdmin()) {
            return ResponseHandler::forbidden("Only Super Admins can perform this action.");
        }

        $validator = Validator::make($request->all(), [
            'role_id' => 'required|uuid|exists:roles,id',
            'permission_id' => 'required|array|min:1',
            'permission_id.*' => 'required|uuid|exists:permissions,id',
        ]);

        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }

        try {
            return DB::transaction(function () use ($request) {
                $role = Role::find($request->role_id);
                if (!$role) {
                    throw new \InvalidArgumentException("Role not found.");
                }

                $permissions = Permission::whereIn('id', $request->permission_id)->get();

                if ($permissions->isEmpty()) {
                    throw new \InvalidArgumentException("No valid permissions found.");
                }

                $guardMismatch = $permissions->filter(fn($p) => $p->guard_name !== $role->guard_name);
                if ($guardMismatch->isNotEmpty()) {
                    $mismatches = $guardMismatch->pluck('name')->all();
                    throw new \InvalidArgumentException("Guard name mismatch for permissions: " . implode(', ', $mismatches));
                }

                $alreadyAssigned = [];
                $newlyAssigned = [];

                foreach ($permissions as $permission) {
                    if ($role->hasPermissionTo($permission)) {
                        $alreadyAssigned[] = $permission->name;
                    } else {
                        $role->givePermissionTo($permission);
                        $newlyAssigned[] = $permission->name;
                    }
                }

                return ResponseHandler::success("Permissions assignment complete.", [
                    'role_id' => $role->id,
                    'newly_assigned' => $newlyAssigned,
                    'already_assigned' => $alreadyAssigned
                ]);
            }, 3); // 3 retry attempts
        } catch (\InvalidArgumentException $e) {
            return ResponseHandler::error($e->getMessage());
        } catch (\Throwable $e) {
            return ResponseHandler::serverError("Failed to assign permissions.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/permissions/revoke",
     *     summary="Revoke one or more permissions from a role",
     *     description="Allows Super Admins to revoke one or more permissions from a specific role. Only permissions that are currently assigned to the role will be revoked.",
     *     operationId="revokePermission",
     *     tags={"Permissions"},
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="Role ID and an array of Permission IDs to be revoked.",
     *         @OA\JsonContent(
     *             required={"role_id", "permission_id"},
     *             @OA\Property(
     *                 property="role_id",
     *                 type="string",
     *                 format="uuid",
     *                 example="c2d9ff1a-8851-4d3b-8a81-74cde9b8c123"
     *             ),
     *             @OA\Property(
     *                 property="permission_id",
     *                 type="array",
     *                 @OA\Items(
     *                     type="string",
     *                     format="uuid",
     *                     example="b606bbb9-bc24-4ac6-8918-5f394f719320"
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Permissions revoked successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Permissions revoked successfully.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized. Only Super Admins can perform this action.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins can perform this action.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Validation error.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function revokePermission(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return ResponseHandler::forbidden("Unauthorized. Valid authentication required.");
            }

            if (!$user->isSuperAdmin()) {
                return ResponseHandler::forbidden("Unauthorized. Only Super Admins can perform this action.");
            }

            $validator = Validator::make($request->all(), [
                'role_id' => 'required|uuid|exists:roles,id',
                'permission_id' => 'required|array|min:1',
                'permission_id.*' => 'required|uuid|exists:permissions,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $roleId = $request->route('roleId') ?? $request->role_id;

            $role = Role::find($roleId);
            if (!$role) {
                return ResponseHandler::notFound("Role not found.");
            }

            $permissions = \App\Models\Permission::whereIn('id', $request->permission_id)->get();
            if ($permissions->isEmpty()) {
                return ResponseHandler::error("No valid permissions found.");
            }

            $revokedCount = 0;
            foreach ($permissions as $permission) {
                if ($role->hasPermissionTo($permission)) {
                    $role->revokePermissionTo($permission);
                    $revokedCount++;
                }
            }

            if ($revokedCount === 0) {
                return ResponseHandler::error("None of the selected permissions are assigned to this role.");
            }

            return ResponseHandler::success("Permissions revoked successfully.");

        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to revoke permission.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }

    /**
     * @OA\Get(
     *     path="/roles/permissions/{userID}",
     *     summary="Fetch all permissions assigned to a user",
     *     description="Retrieve all permissions assigned to a user, including those inherited from roles or assigned directly. Only Super Admins or Tenant Admins can access this endpoint.",
     *     operationId="getUserPermissions",
     *     tags={"Roles", "Permissions"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="userID",
     *         in="path",
     *         description="UUID of the user whose permissions are being fetched",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *             format="uuid",
     *             example="a1234567-89ab-cdef-0123-456789abcdef"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User permissions retrieved successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User permissions retrieved successfully."),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="string", format="uuid"),
     *                     @OA\Property(property="name", type="string"),
     *                     @OA\Property(property="description", type="string"),
     *                     @OA\Property(property="guard_name", type="string")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized access.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins or Tenant Admins can perform this action.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found or no permissions assigned.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="User not found or no permissions assigned.")
     *         )
     *     )
     * )
     */
    public function getUserPermissions(Request $request, $userID)
    {
        try {
            $currentUser = $request->user();
            if (!$currentUser) {
                return ResponseHandler::forbidden("Unauthorized. Valid authentication required.");
            }
            if (!$currentUser->isSuperAdmin() && !$currentUser->isTenantAdmin()) {
                return ResponseHandler::forbidden("Unauthorized. Only Super Admins or Tenant Admins can perform this action.");
            }

            $user = \App\Models\User::find($userID);
            if (!$user) {
                return ResponseHandler::notFound("User not found.");
            }


            $permissions = $user->getAllPermissions();
            if ($permissions->isEmpty()) {
                return ResponseHandler::notFound("No permissions assigned to this user.");
            }

            return ResponseHandler::success("User permissions retrieved successfully.", $permissions);
        } catch (\Exception $exception) {
            return ResponseHandler::serverError("Failed to fetch user permissions.", [
                'exception' => $exception->getMessage()
            ]);
        }
    }

}
