<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Helpers\ResponseHandler;
use Illuminate\Support\Facades\Validator;


/**
 *
 * @OA\Tag(
 *     name="Tenant Management",
 *     description="API Endpoints for managing tenants (businesses/organizations)."
 * )
 */
class TenantController extends Controller
{
    /**
     * @OA\Post(
     *     path="/tenants/create",
     *     summary="Create a new tenant",
     *     description="Creates a new tenant (B2B or B2C). Only users with the Super Admin role can create tenants. For B2B, a unique domain is required; for B2C, the domain is optional.",
     *     operationId="createTenant",
     *     tags={"Tenant Management"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Tenant data to create a new tenant",
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", maxLength=255, example="Acme Corporation"),
     *             @OA\Property(property="domain", type="string", maxLength=255, example="acme.com")
     *         )
     *     ),
     *     @OA\Response(
     * *         response=201,
     * *         description="Tenant created successfully",
     * *         @OA\JsonContent(
     * *             @OA\Property(property="success", type="boolean", example=true),
     * *             @OA\Property(property="message", type="string", example="Tenant created successfully."),
     * *             @OA\Property(property="data", ref="#/components/schemas/Tenant")
     * *         )
     * *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - Unauthorized or validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admin can create tenants."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation errors."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error creating tenant"),
     *             @OA\Property(property="errors", type="string", example="Detailed error message")
     *         )
     *     )
     * )
     */
    public function create(Request $request)
    {
        $superAdminRoleId = config('roles.super_admin_role', 'super_admin');

        $user = $request->user();

        if (!$user || !$user->roles()->where('roles.id', $superAdminRoleId)->exists()) {
            return ResponseHandler::forbidden("Unauthorized. Only Super Admins can access this.");
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:tenants,name',
            'domain' => 'nullable|string|max:255|unique:tenants,domain'
        ]);

        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }

        try {
            $tenant = Tenant::create([
                'id' => Str::uuid(),
                'name' => $request->name,
                'domain' => $request->domain,
            ]);
        } catch (QueryException $queryException) {
            Log::error('Database Query Exception: ' . $queryException->getMessage() . "\n" . $queryException->getTraceAsString());
            return ResponseHandler::error("Database error creating tenant.", 500);
        } catch (PDOException $pdoException) {
            Log::error('PDO Exception: ' . $pdoException->getMessage() . "\n" . $pdoException->getTraceAsString());
            return ResponseHandler::error("Database connection error.", 500);
        } catch (\Exception $exception) {
            Log::error('General Exception: ' . $exception->getMessage() . "\n" . $exception->getTraceAsString());
            return ResponseHandler::error("Error creating tenant.", 500);
        }

        return ResponseHandler::success("Tenant created successfully.", $tenant, 201);
    }

    /**
     * @OA\Get(
     *     path="/tenants",
     *     summary="List all tenants",
     *     description="Retrieve a paginated list of all tenants. Only Super Admins can access this.",
     *     operationId="listTenants",
     *     tags={"Tenant Management"},
     *     security={{"bearerAuth":{}}},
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
     *         description="Number of tenants per page",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="Filter by tenant name",
     *         required=false,
     *         @OA\Schema(type="string", example="Acme Corp")
     *     ),
     *     @OA\Parameter(
     *         name="domain",
     *         in="query",
     *         description="Filter by tenant domain",
     *         required=false,
     *         @OA\Schema(type="string", example="acme.com")
     *     ),
     *     @OA\Parameter(
     *         name="created_at",
     *         in="query",
     *         description="Filter by creation date (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date", example="2025-03-16")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Sort by column (name, created_at)",
     *         required=false,
     *         @OA\Schema(type="string", example="name")
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         description="Sort order (asc or desc)",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"}, example="asc")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful response with tenant list",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Tenants retrieved successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="tenants", type="array",
     *                     @OA\Items(ref="#/components/schemas/Tenant")
     *                 ),
     *                 @OA\Property(property="pagination", type="object",
     *                     @OA\Property(property="current_page", type="integer", example=1),
     *                     @OA\Property(property="per_page", type="integer", example=10),
     *                     @OA\Property(property="total", type="integer", example=100)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized access",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins can access this.")
     *         )
     *     )
     * )
     */
    public function index(Request $request)
    {
        try {
            $superAdminRoleId = config('roles.super_admin_role', 'super_admin');

            $user = $request->user();

            if (!$user || !$user->roles()->where('roles.id', $superAdminRoleId)->exists()) {
                return ResponseHandler::forbidden("Unauthorized. Only Super Admins can access this.");
            }

            $validator = Validator::make($request->all(), [
                'page' => 'nullable|integer|min:1',
                'limit' => 'nullable|integer|min:1|max:100',
                'name' => 'nullable|string|max:255',
                'domain' => 'nullable|string|max:255',
                'created_at' => 'nullable|date_format:Y-m-d',
                'sort_by' => 'nullable|in:name,created_at',
                'order' => 'nullable|in:asc,desc',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $page = $request->query('page', 1);
            $limit = $request->query('limit', 10);
            $sortBy = $request->query('sort_by', 'created_at');
            $order = $request->query('order', 'desc');

            $query = Tenant::query();

            if ($request->filled('name')) {
                $query->where('name', 'like', '%' . $request->query('name') . '%');
            }
            if ($request->filled('domain')) {
                $query->where('domain', 'like', '%' . $request->query('domain') . '%');
            }
            if ($request->filled('created_at')) {
                $query->whereDate('created_at', '=', $request->query('created_at'));
            }

            $query->orderBy($sortBy, $order);

            $tenants = $query->paginate($limit, ['*'], 'page', $page);

            return ResponseHandler::success('Tenants retrieved successfully.', [
                'tenants' => $tenants->items(),
                'pagination' => [
                    'current_page' => $tenants->currentPage(),
                    'per_page' => $tenants->perPage(),
                    'total' => $tenants->total(),
                ]
            ]);
        } catch (\Throwable $exception) {
            return ResponseHandler::serverError("Error retrieving tenants", $exception->getMessage());
        }
    }
}
