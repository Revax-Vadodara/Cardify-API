<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Helpers\ResponseHandler;

/**
 * @OA\Tag(name="Plans")
 */
class PlanController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/plans/create",
     *     summary="Create a new subscription plan",
     *     tags={"Plans"},
     *     operationId="createPlan",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "price", "duration_days", "features", "api_access"},
     *             @OA\Property(property="name", type="string", example="Premium"),
     *             @OA\Property(property="price", type="number", format="float", example=99.99),
     *             @OA\Property(property="duration_days", type="integer", example=30),
     *             @OA\Property(
     *                 property="features",
     *                 type="array",
     *                 @OA\Items(type="string", format="uuid", example="uuid-of-feature")
     *             ),
     *             @OA\Property(property="api_access", type="boolean", example=true),
     *             @OA\Property(property="api_rate_limit", type="integer", example=1000, nullable=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Plan created successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Plan created successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="price", type="number"),
     *                 @OA\Property(property="duration_days", type="integer"),
     *                 @OA\Property(property="features", type="array", @OA\Items(type="string", format="uuid")),
     *                 @OA\Property(property="api_access", type="boolean"),
     *                 @OA\Property(property="api_rate_limit", type="integer"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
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
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins can create plans.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Plan name already exists.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Plan name already exists.")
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
                'features.*' => 'uuid|exists:features,id',
                'api_access' => 'required|boolean',
                'api_rate_limit' => 'nullable|integer|min:1'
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
                'features' => $request->features,
                'api_access' => $request->api_access,
                'api_rate_limit' => $request->api_rate_limit ?? 1000,
            ]);

            $plan->features()->sync($request->features);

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
            return ResponseHandler::serverError("Failed to create plan.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/plans",
     *     summary="Get all active plans with optional filters",
     *     tags={"Plans"},
     *     operationId="getAllPlans",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="name", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="min_price", in="query", required=false, @OA\Schema(type="number")),
     *     @OA\Parameter(name="max_price", in="query", required=false, @OA\Schema(type="number")),
     *     @OA\Parameter(name="api_access", in="query", required=false, @OA\Schema(type="boolean")),
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="limit", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="List of plans retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Plans retrieved successfully."),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Plan"))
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
            $query = Plan::with('features')->whereNull('deleted_at');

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
                            'description' => $feature->description
                        ];
                    }),
                    'api_access' => $plan->api_access,
                    'api_rate_limit' => $plan->api_rate_limit];
            });

            $plans->setCollection($mapped);
            return ResponseHandler::success("Plans retrieved successfully.", $plans);
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to retrieve plans.", [
                'exception' => $e->getMessage()
            ]);
        }
    }


}
