<?php

namespace App\Http\Controllers;

use App\Mail\TenantInvitationMail;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserRoles;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Helpers\ResponseHandler;
use Illuminate\Support\Facades\Validator;
use PDOException;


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
     *     summary="Create a new tenant and assign current user as tenant admin",
     *     description="Creates a new tenant and associates the authenticated user with the tenant. Also assigns 'tenant_admin' role within this tenant.",
     *     operationId="createTenant",
     *     tags={"Tenant Management"},
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="Tenant data to create a new tenant",
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", maxLength=255, example="Acme Corporation"),
     *             @OA\Property(property="domain", type="string", maxLength=255, nullable=true, example="acme.com")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Tenant created and user assigned as tenant admin.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Tenant created successfully."),
     *             @OA\Property(property="data", ref="#/components/schemas/Tenant")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized or forbidden.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Valid authentication required."),
     *             @OA\Property(property="errors", type="object", nullable=true)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Validation failed.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error while creating tenant.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error creating tenant."),
     *             @OA\Property(property="errors", type="string", example="Detailed exception message")
     *         )
     *     )
     * )
     */
    public function create(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return ResponseHandler::forbidden(message: "Unauthorized. Valid authentication required.");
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

            $user = $request->user();
            $user->tenants()->syncWithoutDetaching([(string)$tenant->id]);
            $tenantAdminRole = Role::where('name', 'tenant_admin')->first();

            if ($tenantAdminRole) {
                UserRoles::create([
                    'model_id' => $user->id,
                    'role_id' => $tenantAdminRole->id,
                    'tenant_uuid' => $tenant->id,
                    'model_type' => User::class,
                ]);
            } else {
                Log::warning("Tenant Admin role not found during tenant creation.");
            }

            return ResponseHandler::success("Tenant created successfully.", $tenant, 201);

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
    public function getAllTenants(Request $request)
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

    /**
     * @OA\Get(
     *     path="/tenants/{id}",
     *     summary="Retrieve tenant details",
     *     description="Retrieves tenant details for the specified tenant ID. Requires valid authentication.",
     *     operationId="showTenant",
     *     tags={"Tenant Management"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="UUID of the tenant to retrieve",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *             format="uuid"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tenant details retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Tenant details retrieved successfully."),
     *             @OA\Property(property="data", ref="#/components/schemas/Tenant")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Valid authentication required",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Valid authentication required.")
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
     *         response=404,
     *         description="Tenant not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Tenant not found.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error while retrieving tenant",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error retrieving tenant."),
     *             @OA\Property(property="errors", type="string", example="Detailed error message")
     *         )
     *     )
     * )
     */
    public function getSpecificTenant(Request $request, $id)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return ResponseHandler::forbidden("Unauthorized. Valid authentication required.");
            }

            $validator = Validator::make(['id' => $id], [
                'id' => 'required|uuid|exists:tenants,id'
            ]);
            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $tenant = Tenant::find($id);
            if (!$tenant) {
                return ResponseHandler::notFound("Tenant not found.");
            }

            return ResponseHandler::success("Tenant details retrieved successfully.", $tenant);

        } catch (\Throwable $exception) {
            Log::error('Error retrieving tenant: ' . $exception->getMessage());
            return ResponseHandler::serverError("Error retrieving tenant.", $exception->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/tenants/user/{id}",
     *     summary="Retrieve a user's tenants",
     *     description="Retrieves a paginated list of tenants associated with the specified user. Requires valid authentication.",
     *     operationId="getUserTenants",
     *     tags={"Tenant Management"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="UUID of the user for which to retrieve associated tenants",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *             format="uuid"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tenants retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Tenants retrieved successfully."),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="tenants",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/Tenant")
     *                 ),
     *                 @OA\Property(
     *                     property="pagination",
     *                     type="object",
     *                     @OA\Property(property="current_page", type="integer", example=1),
     *                     @OA\Property(property="per_page", type="integer", example=10),
     *                     @OA\Property(property="total", type="integer", example=100)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Valid authentication required",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Valid authentication required.")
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
     *         description="Server error while retrieving tenants",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error retrieving tenants."),
     *             @OA\Property(property="errors", type="string", example="Detailed error message")
     *         )
     *     )
     * )
     */

    public function getUserTenants(Request $request, $id)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return ResponseHandler::forbidden("Unauthorized. Valid authentication required.");
            }

            $validator = Validator::make(['id' => $id], [
                'id' => 'required|uuid|exists:users,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $tenants = Tenant::query()
                ->join('tenant_user', 'tenants.id', '=', 'tenant_user.tenant_id')
                ->where('tenant_user.user_id', $id)
                ->whereNull('tenants.deleted_at')
                ->select('tenants.*')
                ->orderBy('tenants.created_at', 'desc')
                ->paginate(10);

            return ResponseHandler::success("Tenants retrieved successfully.", [
                'tenants' => $tenants->items(),
                'pagination' => [
                    'current_page' => $tenants->currentPage(),
                    'per_page' => $tenants->perPage(),
                    'total' => $tenants->total(),
                ]
            ]);

        } catch (\Throwable $exception) {
            Log::error('Error retrieving tenants: ' . $exception->getMessage());
            return ResponseHandler::serverError("Error retrieving tenants.", $exception->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/tenants/update",
     *     summary="Update an existing tenant",
     *     description="Allows Super Admins or Tenant Admins to update tenant details such as name and domain.",
     *     operationId="updateTenant",
     *     tags={"Tenant Management"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Tenant data to be updated",
     *         @OA\JsonContent(
     *             required={"tenant_id"},
     *             @OA\Property(property="tenant_id", type="string", format="uuid", example="5a341129-020d-11f0-bac0-9e24d7cb74e1"),
     *             @OA\Property(property="name", type="string", nullable=true, maxLength=255, example="Updated Corporation"),
     *             @OA\Property(property="domain", type="string", nullable=true, maxLength=255, example="updated.com")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tenant updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Tenant updated successfully."),
     *             @OA\Property(property="data", ref="#/components/schemas/Tenant")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized access",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized access. Only Super Admins or Tenant Admins can update tenant details.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Tenant not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Tenant not found.")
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
     *             @OA\Property(property="message", type="string", example="Error updating tenant."),
     *             @OA\Property(property="errors", type="string", example="Detailed error message")
     *         )
     *     )
     * )
     */
    public function updateTenant(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return ResponseHandler::forbidden("Unauthorized. Valid authentication required.");
            }

            $validator = Validator::make($request->all(), [
                'tenant_id' => 'required|uuid|exists:tenants,id',
                'name' => 'nullable|string|max:255|unique:tenants,name,' . $request->tenant_id,
                'domain' => 'nullable|string|max:255|unique:tenants,domain,' . $request->tenant_id,
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $tenant = Tenant::where('id', $request->tenant_id)->first();
            if (!$tenant) {
                return ResponseHandler::notFound("Tenant not found.");
            }

            $superAdminRole = config('roles.super_admin_role', 'super_admin');
            $isSuperAdmin = $user->roles()->where('roles.id', $superAdminRole)->exists();
            $isTenantAdmin = $user->tenants()->where('tenants.id', $tenant->id)->exists();

            if (!$isSuperAdmin && !$isTenantAdmin) {
                return ResponseHandler::forbidden("Unauthorized access. Only Super Admins or Tenant Admins can update tenant details.");
            }

            $tenant->update([
                'name' => $request->name ?? $tenant->name,
                'domain' => $request->domain ?? $tenant->domain,
            ]);

            return ResponseHandler::success("Tenant updated successfully.", $tenant);
        } catch (\Throwable $exception) {
            Log::error('Error updating tenant: ' . $exception->getMessage());
            return ResponseHandler::serverError("Error updating tenant.", $exception->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/tenants/remove",
     *     summary="Remove a tenant (soft delete)",
     *     description="Super Admins can remove any tenant. Tenant Admins can remove only tenants they created.",
     *     operationId="removeTenant",
     *     tags={"Tenant Management"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Tenant ID to be removed",
     *         @OA\JsonContent(
     *             required={"tenant_id"},
     *             @OA\Property(property="tenant_id", type="string", format="uuid", example="5a341129-020d-11f0-bac0-9e24d7cb74e1")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tenant removed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Tenant removed successfully.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized access",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins or Tenant Admins can remove tenants.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Tenant not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Tenant not found.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error removing tenant."),
     *             @OA\Property(property="errors", type="string", example="Detailed error message")
     *         )
     *     )
     * )
     */
    public function removeTenant(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return ResponseHandler::forbidden("Unauthorized. Valid authentication required.");
            }

            $validator = Validator::make($request->all(), [
                'tenant_id' => 'required|uuid|exists:tenants,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $tenant = Tenant::where('id', $request->tenant_id)->first();
            if (!$tenant) {
                return ResponseHandler::notFound("Tenant not found.");
            }

            $superAdminRole = config('roles.super_admin_role', 'super_admin');
            $isSuperAdmin = $user->roles()->where('roles.id', $superAdminRole)->exists();
            $isTenantAdmin = $user->tenants()->where('tenants.id', $tenant->id)->exists();

            if (!$isSuperAdmin && !$isTenantAdmin) {
                return ResponseHandler::forbidden("Unauthorized access. Only Super Admins or Tenant Admins can remove tenants.");
            }

            $tenant->delete();

            return ResponseHandler::success("Tenant removed successfully.");
        } catch (\Throwable $exception) {
            Log::error('Error removing tenant: ' . $exception->getMessage());
            return ResponseHandler::serverError("Error removing tenant.", $exception->getMessage());
        }
    }

    public function inviteUser(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return ResponseHandler::unauthorized("Valid authentication required.");
            }

            $validator = Validator::make($request->all(), [
                'tenant_id' => 'required|uuid|exists:tenants,id',
                'email' => 'required|email|max:255',
                'role_id' => 'required|uuid|exists:roles,id'
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $tenant = Tenant::find($request->tenant_id);
            if (!$tenant) {
                return ResponseHandler::notFound("Tenant not found.");
            }

            // Check if user already exists
            $existingUser = User::where('email', $request->email)->first();

            if (!$existingUser) {
                // Create a new user in pending state
                $newUser = User::create([
                    'id' => Str::uuid(),
                    'email' => $request->email,
                    'name' => 'Pending User',
                    'username' => 'pending_' . Str::random(5),
                    'password' => bcrypt(Str::random(12)),
                    'is_active' => false,
                    'status' => 'pending',
                ]);

                $userId = $newUser->id;
            } else {
                $userId = $existingUser->id;
            }

            // Link user to tenant in tenant_user table
            UserRoles::updateOrCreate(
                ['user_uuid' => $userId, 'tenant_uuid' => $tenant->id],
                ['role_uuid' => $request->role_id]
            );

            // Send email invitation
            Mail::to($request->email)->send(new TenantInvitationMail($tenant, $user));

            // Log the action
            AuditLog::create([
                'id' => Str::uuid(),
                'user_id' => $user->id,
                'tenant_id' => $tenant->id,
                'action' => "Invited {$request->email} to join tenant {$tenant->name}",
                'ip_address' => $request->ip()
            ]);

            return ResponseHandler::success("Invitation sent successfully.");
        } catch (\Throwable $exception) {
            Log::error('Error inviting user: ' . $exception->getMessage());
            return ResponseHandler::serverError("Error sending invitation.", $exception->getMessage());
        }
    }

}
