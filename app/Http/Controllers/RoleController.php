<?php

namespace App\Http\Controllers;

use App\Models\Role;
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
            $superAdminRoleId = config('roles.super_admin_role', 'super_admin');

            $user = $request->user();

            if (!$user || !$user->roles()->where('roles.id', $superAdminRoleId)->exists()) {
                return ResponseHandler::forbidden("Unauthorized. Only Super Admins can access this.");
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


}
