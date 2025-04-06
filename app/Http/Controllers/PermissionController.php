<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use Illuminate\Http\Request;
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
    public function createPermission(Request $request)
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

            $name = strtolower(trim($request->module) . ':' . trim($request->operation));

            if (Permission::where('name', $name)->exists()) {
                return ResponseHandler::error("Permission already exists.");
            }

            $permission = Permission::create([
                'id' => Str::uuid()->toString(),
                'name' => $name,
                'description' => $request->description,
                'is_dynamic' => $request->is_dynamic ?? false,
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
    public function getPermissions(Request $request)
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

}
