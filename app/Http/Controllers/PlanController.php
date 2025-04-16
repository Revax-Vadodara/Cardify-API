<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Helpers\ResponseHandler;
use Illuminate\Support\Facades\DB;
/**
 * @OA\Tag(name="Plans")
 */
class PlanController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/plans/create",
     *     summary="Create a new subscription plan with feature-level access control",
     *     operationId="createPlan",
     *     tags={"Plans"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "price", "duration_days", "features", "api_access"},
     *             @OA\Property(property="name", type="string", example="Premium Plus"),
     *             @OA\Property(property="price", type="number", format="float", example=109.99),
     *             @OA\Property(property="duration_days", type="integer", example=30),
     *             @OA\Property(
     *                 property="features",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     required={"id"},
     *                     @OA\Property(property="id", type="string", format="uuid", example="2ee21529-8b4e-496f-bcc8-8b00ce34a069"),
     *                     @OA\Property(property="limit", type="integer", example=100, nullable=true),
     *                     @OA\Property(property="access", type="string", example="full", nullable=true,
     *                         description="Access level: viewer, editor, export, full, admin"
     *                     )
     *                 )
     *             ),
     *             @OA\Property(property="api_access", type="boolean", example=true),
     *             @OA\Property(property="api_rate_limit", type="integer", example=1500, nullable=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Plan created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Plan created successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="price", type="number"),
     *                 @OA\Property(property="duration_days", type="integer"),
     *                 @OA\Property(
     *                     property="features",
     *                     type="array",
     *                     @OA\Items(type="object",
     *                         @OA\Property(property="id", type="string", format="uuid"),
     *                         @OA\Property(property="limit", type="integer", nullable=true),
     *                         @OA\Property(property="access", type="string", nullable=true)
     *                     )
     *                 ),
     *                 @OA\Property(property="api_access", type="boolean"),
     *                 @OA\Property(property="api_rate_limit", type="integer"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation failed",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - not a Super Admin",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins can create plans.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to create plan."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function createPlan(Request $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can create plans.");
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|unique:plans,name',
                'price' => 'required|numeric|min:0',
                'duration_days' => 'required|integer|min:1',
                'features' => 'required|array|min:1',
                'features.*.id' => 'required|uuid|exists:features,id',
                'features.*.limit' => 'nullable|integer|min:0',
                'features.*.access' => 'nullable|string|in:viewer,editor,export,full,admin',
                'api_access' => 'required|boolean',
                'api_rate_limit' => 'nullable|integer|min:1',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $planId = Str::uuid()->toString();

            $plan = Plan::create([
                'id' => $planId,
                'name' => $request->name,
                'price' => $request->price,
                'duration_days' => $request->duration_days,
                'features' => null, // legacy storage
                'api_access' => $request->api_access,
                'api_rate_limit' => $request->api_rate_limit ?? 1000,
            ]);

            $featureData = [];
            $timestamp = now();

            foreach ($request->features as $feature) {
                $featureData[$feature['id']] = [
                    'limit' => $feature['limit'] ?? null,
                    'access' => $feature['access'] ?? null,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp
                ];
            }

            $plan->features()->sync($featureData);

            DB::commit();

            return ResponseHandler::success("Plan created successfully.", [
                'id' => $plan->id,
                'name' => $plan->name,
                'price' => $plan->price,
                'duration_days' => $plan->duration_days,
                'features' => $request->features,
                'api_access' => $plan->api_access,
                'api_rate_limit' => $plan->api_rate_limit,
                'created_at' => $plan->created_at,
                'updated_at' => $plan->updated_at,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return ResponseHandler::serverError("Failed to create plan.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/plans",
     *     summary="Retrieve all active subscription plans with filters",
     *     tags={"Plans"},
     *     operationId="getAllPlans",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="name", in="query", required=false, description="Filter by plan name", @OA\Schema(type="string")),
     *     @OA\Parameter(name="min_price", in="query", required=false, description="Minimum price filter", @OA\Schema(type="number", format="float")),
     *     @OA\Parameter(name="max_price", in="query", required=false, description="Maximum price filter", @OA\Schema(type="number", format="float")),
     *     @OA\Parameter(name="api_access", in="query", required=false, description="Filter by API access availability", @OA\Schema(type="boolean")),
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *     @OA\Parameter(name="limit", in="query", required=false, @OA\Schema(type="integer", example=20)),
     *
     *     @OA\Response(
     *         response=200,
     *         description="List of plans retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Plans retrieved successfully."),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(
     *                     property="data",
     *                     type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="string", format="uuid", example="uuid-of-plan"),
     *                         @OA\Property(property="name", type="string", example="Premium Plan"),
     *                         @OA\Property(property="price", type="number", example=99.99),
     *                         @OA\Property(property="duration_days", type="integer", example=30),
     *                         @OA\Property(property="api_access", type="boolean", example=true),
     *                         @OA\Property(property="api_rate_limit", type="integer", example=1000),
     *                         @OA\Property(property="created_at", type="string", format="date-time", example="2025-04-01T10:00:00Z"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time", example="2025-04-01T10:00:00Z"),
     *                         @OA\Property(
     *                             property="features",
     *                             type="array",
     *                             @OA\Items(
     *                                 @OA\Property(property="id", type="string", format="uuid", example="uuid-of-feature"),
     *                                 @OA\Property(property="name", type="string", example="Analytics"),
     *                                 @OA\Property(property="summary", type="string", example="Access to user analytics."),
     *                                 @OA\Property(property="description", type="string", example="Allows full access to card engagement metrics."),
     *                                 @OA\Property(property="limit", type="integer", nullable=true, example=100),
     *                                 @OA\Property(property="access", type="string", nullable=true, example="full")
     *                             )
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(property="total", type="integer", example=3),
     *                 @OA\Property(property="last_page", type="integer", example=1),
     *                 @OA\Property(property="per_page", type="integer", example=20)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to retrieve plans."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function getAllPlans(Request $request): JsonResponse
    {
        try {
            $query = Plan::with(['planFeatures.feature'])->whereNull('deleted_at');

            if ($request->has('name')) {
                $query->where('name', 'like', '%' . $request->query('name') . '%');
            }

            if ($request->has('min_price')) {
                $query->where('price', '>=', $request->query('min_price'));
            }

            if ($request->has('max_price')) {
                $query->where('price', '<=', $request->query('max_price'));
            }

            if ($request->has('api_access')) {
                $query->where('api_access', filter_var($request->query('api_access'), FILTER_VALIDATE_BOOLEAN));
            }

            $limit = $request->query('limit', 20);
            $plans = $query->orderBy('created_at', 'desc')->paginate($limit);

            $mapped = $plans->getCollection()->map(function ($plan) {
                return [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'price' => $plan->price,
                    'duration_days' => $plan->duration_days,
                    'features' => $plan->planFeatures->map(function ($planFeature) {
                        $feature = $planFeature->feature;

                        return [
                            'id' => $feature->id,
                            'name' => $feature->name,
                            'summary' => $feature->summary,
                            'description' => $feature->description,
                            'limit' => $planFeature->limit,
                            'access' => $planFeature->access
                        ];
                    }),
                    'api_access' => $plan->api_access,
                    'api_rate_limit' => $plan->api_rate_limit,
                    'created_at' => optional($plan->created_at)->toIso8601String(),
                    'updated_at' => optional($plan->updated_at)->toIso8601String()
                ];
            });

            $plans->setCollection($mapped);
            return ResponseHandler::success("Plans retrieved successfully.", $plans);
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to retrieve plans.", [
                'exception' => $e->getMessage()
            ]);
        }
    }


    /**
     * @OA\Get(
     *     path="/api/plans/{id}",
     *     summary="Get details of a specific plan",
     *     tags={"Plans"},
     *     operationId="getPlanById",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID of the plan",
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Plan details retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Plan details retrieved successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="price", type="number"),
     *                 @OA\Property(property="duration_days", type="integer"),
     *                 @OA\Property(property="features", type="array", @OA\Items(
     *                     @OA\Property(property="id", type="string"),
     *                     @OA\Property(property="name", type="string"),
     *                     @OA\Property(property="summary", type="string"),
     *                     @OA\Property(property="description", type="string"),
     *                     @OA\Property(property="created_at", type="string", format="date-time"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time")
     *                 )),
     *                 @OA\Property(property="api_access", type="boolean"),
     *                 @OA\Property(property="api_rate_limit", type="integer"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Plan not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="error", type="string", example="Plan not found.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="error", type="string", example="Failed to retrieve plan details.")
     *         )
     *     )
     * )
     */
    public function getPlanById(Request $request,string $id): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user) {
                return ResponseHandler::unauthorized("Unauthorized. Please log in.");
            }

            $plan = Plan::with(['planFeatures.feature'])
                ->where('id', $id)
                ->whereNull('deleted_at')
                ->first();

            if (!$plan) {
                return ResponseHandler::notFound("Plan not found.");
            }

            return ResponseHandler::success("Plan details retrieved successfully.", [
                'id' => $plan->id,
                'name' => $plan->name,
                'price' => $plan->price,
                'duration_days' => $plan->duration_days,
                'features' => $plan->planFeatures->map(function ($pf) {
                    $feature = $pf->feature;
                    return [
                        'id' => $feature->id,
                        'name' => $feature->name,
                        'summary' => $feature->summary,
                        'description' => $feature->description,
                    ];
                }),
                'api_access' => $plan->api_access,
                'api_rate_limit' => $plan->api_rate_limit,
            ]);
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to retrieve plan details.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/plans/update",
     *     summary="Update an existing subscription plan",
     *     description="Allows super admins to update a plan and its associated feature configurations.",
     *     tags={"Plans"},
     *     operationId="updatePlan",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id", "name", "price", "duration_days", "features", "api_access"},
     *             @OA\Property(property="id", type="string", format="uuid", example="acff3f91-d78c-4ffc-b6b4-fe4938028ce3"),
     *             @OA\Property(property="name", type="string", example="Premium Plus"),
     *             @OA\Property(property="price", type="number", format="float", example=109.99),
     *             @OA\Property(property="duration_days", type="integer", example=30),
     *             @OA\Property(
     *                 property="features",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     required={"id"},
     *                     @OA\Property(property="id", type="string", format="uuid", example="2ee21529-8b4e-496f-bcc8-8b00ce34a069"),
     *                     @OA\Property(property="limit", type="integer", example=100, nullable=true),
     *                     @OA\Property(property="access", type="string", enum={"viewer", "editor", "export", "full", "admin"}, example="full", nullable=true)
     *                 )
     *             ),
     *             @OA\Property(property="api_access", type="boolean", example=true),
     *             @OA\Property(property="api_rate_limit", type="integer", example=1000)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Plan updated successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Plan updated successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="price", type="number"),
     *                 @OA\Property(property="duration_days", type="integer"),
     *                 @OA\Property(property="features", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="api_access", type="boolean"),
     *                 @OA\Property(property="api_rate_limit", type="integer"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad Request",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized access",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Plan not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Plan not found.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Server Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to update plan."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function updatePlan(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can update plans.");
            }

            $validator = Validator::make($request->all(), [
                'id' => 'required|uuid|exists:plans,id',
                'name' => 'required|string',
                'price' => 'required|numeric|min:0',
                'duration_days' => 'required|integer|min:1',
                'features' => 'required|array|min:1',
                'features.*.id' => 'required|uuid|exists:features,id',
                'features.*.limit' => 'nullable|integer|min:0',
                'features.*.access' => 'nullable|string|in:viewer,editor,export,full,admin',
                'api_access' => 'required|boolean',
                'api_rate_limit' => 'nullable|integer|min:1'
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            DB::beginTransaction();

            $plan = Plan::where('id', $request->id)->whereNull('deleted_at')->first();

            if (!$plan) {
                return ResponseHandler::notFound("Plan not found.");
            }

            $plan->update([
                'name' => $request->name,
                'price' => $request->price,
                'duration_days' => $request->duration_days,
                'api_access' => $request->api_access,
                'api_rate_limit' => $request->api_rate_limit ?? 1000,
            ]);

            $pivotData = [];
            $now = now();
            foreach ($request->features as $feature) {
                $pivotData[$feature['id']] = [
                    'limit' => $feature['limit'] ?? null,
                    'access' => $feature['access'] ?? null,
                    'updated_at' => $now,
                    'created_at' => $now
                ];
            }

            $plan->features()->sync($pivotData);

            DB::commit();

            return ResponseHandler::success("Plan updated successfully.", [
                'id' => $plan->id,
                'name' => $plan->name,
                'price' => $plan->price,
                'duration_days' => $plan->duration_days,
                'features' => $request->features,
                'api_access' => $plan->api_access,
                'api_rate_limit' => $plan->api_rate_limit,
                'updated_at' => $plan->updated_at,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHandler::serverError("Failed to update plan.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/plans/delete",
     *     summary="Soft-delete a subscription plan",
     *     tags={"Plans"},
     *     operationId="deletePlan",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id"},
     *             @OA\Property(property="id", type="string", format="uuid", example="uuid-of-the-plan")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Plan soft-deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Plan soft-deleted successfully.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Plan not found or already deleted",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Plan not found or already deleted.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Plan has active subscriptions",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Plan has active subscriptions. Cannot delete.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to delete plan."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function deletePlan(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can delete plans.");
            }

            $validator = Validator::make($request->all(), [
                'id' => 'required|uuid|exists:plans,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $plan = Plan::where('id', $request->id)->whereNull('deleted_at')->first();

            if (!$plan) {
                return ResponseHandler::notFound("Plan not found or already deleted.");
            }

            if ($plan->subscriptions()->whereNull('deleted_at')->exists()) {
                return ResponseHandler::error("Plan has active subscriptions. Cannot delete.");
            }

            $plan->delete();

            return ResponseHandler::success("Plan deleted successfully.");
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to delete plan.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/plans/restore",
     *     summary="Restore a soft-deleted subscription plan",
     *     tags={"Plans"},
     *     operationId="restorePlan",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id"},
     *             @OA\Property(property="id", type="string", format="uuid", example="uuid-of-deleted-plan")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Plan restored successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Plan restored successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Plan not found or not deleted",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Plan not found or not deleted.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to restore plan."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function restorePlan(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can restore plans.");
            }

            $validator = Validator::make($request->all(), [
                'id' => 'required|uuid|exists:plans,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $plan = Plan::withTrashed()->where('id', $request->id)->first();

            if (!$plan || $plan->deleted_at === null) {
                return ResponseHandler::notFound("Plan not found or not deleted.");
            }

            $plan->restore();

            return ResponseHandler::success("Plan restored successfully.", [
                'id' => $plan->id,
                'name' => $plan->name,
                'deleted_at' => $plan->deleted_at
            ]);
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to restore plan.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

}
