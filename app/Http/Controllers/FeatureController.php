<?php

namespace App\Http\Controllers;

use App\Models\Feature;
use Illuminate\Http\Request;
use App\Helpers\ResponseHandler;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * @OA\Tag(name="Features")
 */
class FeatureController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/features/create",
     *     summary="Create a new feature",
     *     description="Only Super Admins can create new features. These are linked to permissions and plans.",
     *     operationId="createFeature",
     *     tags={"Features"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="Analytics & Insights"),
     *             @OA\Property(property="summary", type="string", example="Provides data analytics tools"),
     *             @OA\Property(property="description", type="string", example="Includes reporting, exports, dashboard customization")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Feature created successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Feature created successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="summary", type="string"),
     *                 @OA\Property(property="description", type="string"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Only Super Admins can access this.")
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
     *         response=409,
     *         description="Feature with the same name exists",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="A feature with this name already exists.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function createFeature(Request $request)
    {
        try {
            $authUser = $request->user();

            if (!$authUser || !$authUser->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can access this.");
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:features,name',
                'summary' => 'nullable|string',
                'description' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $feature = Feature::create([
                'id' => Str::uuid()->toString(),
                'name' => $request->name,
                'summary' => $request->summary,
                'description' => $request->description,
            ]);

            return ResponseHandler::success("Feature created successfully.", $feature, 201);
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to create feature.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/feature",
     *     summary="Get all active features",
     *     description="Retrieves a list of all active (non-deleted) features. Optionally allows filtering by feature name.",
     *     operationId="getAllFeatures",
     *     tags={"Features"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         required=false,
     *         description="Filter by partial or full feature name",
     *         @OA\Schema(type="string", example="Analytics")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="List of features retrieved successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Features retrieved successfully."),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string", example="Analytics & Insights"),
     *                 @OA\Property(property="summary", type="string", example="Provides data analytics tools"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             ))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to retrieve features."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function getAllFeatures(Request $request)
    {
        try {
            $query = Feature::query()->whereNull('deleted_at');

            if ($request->has('name')) {
                $query->where('name', 'like', '%' . $request->query('name') . '%');
            }

            $features = $query
                ->select('id', 'name', 'summary', 'created_at', 'updated_at')
                ->orderBy('created_at', 'desc')
                ->get();

            if ($features->isEmpty()) {
                return ResponseHandler::success("No active features found.", []);
            }

            return ResponseHandler::success("Features retrieved successfully.", $features);
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to retrieve features.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/features/{id}",
     *     summary="Get a specific feature by ID",
     *     description="Retrieves details about a specific feature by UUID. Skips soft-deleted records.",
     *     operationId="getFeatureById",
     *     tags={"Features"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID of the feature",
     *         @OA\Schema(type="string", format="uuid", example="feature-uuid-1")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Feature details retrieved successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Feature details retrieved successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="summary", type="string"),
     *                 @OA\Property(property="description", type="string"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Feature not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Feature not found.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to retrieve feature."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function getFeatureById(Request $request, string $id)
    {
        try {
            if (!preg_match('/^[0-9a-fA-F\-]{36}$/', $id)) {
                return ResponseHandler::validationError([
                    'id' => ['The provided feature ID must be a valid UUID.']
                ]);
            }

            $feature = Feature::where('id', $id)->whereNull('deleted_at')->first();

            if (!$feature) {
                return ResponseHandler::notFound("Feature not found.");
            }

            return ResponseHandler::success("Feature details retrieved successfully.", $feature);
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to retrieve feature.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/features/update",
     *     summary="Update a feature by ID",
     *     description="Allows updating name, summary, and description of an existing feature. Only active features are updatable.",
     *     operationId="updateFeature",
     *     tags={"Features"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id", "name"},
     *             @OA\Property(property="id", type="string", format="uuid", example="feature-uuid-1"),
     *             @OA\Property(property="name", type="string", example="Analytics & Insights Pro"),
     *             @OA\Property(property="summary", type="string", example="Enhanced analytics tools"),
     *             @OA\Property(property="description", type="string", example="Now includes predictive analytics and advanced reporting options.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Feature updated successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Feature updated successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="summary", type="string"),
     *                 @OA\Property(property="description", type="string"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=404,
     *         description="Feature not found.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Feature not found.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=400,
     *         description="Bad request - validation failed or invalid update.",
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
     *             @OA\Property(property="message", type="string", example="Failed to update feature."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function updateFeature(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can update features.");
            }

            $validator = Validator::make($request->all(), [
                'id' => 'required|uuid|exists:features,id',
                'name' => 'required|string|max:255|unique:features,name,' . $request->id,
                'summary' => 'nullable|string',
                'description' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $feature = Feature::where('id', $request->id)
                ->whereNull('deleted_at')
                ->first();

            if (!$feature) {
                return ResponseHandler::notFound("Feature not found.");
            }

            $feature->update([
                'name' => $request->name,
                'summary' => $request->summary,
                'description' => $request->description,
            ]);

            return ResponseHandler::success("Feature updated successfully.", $feature);

        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to update feature.", [
                'exception' => $e->getMessage()
            ]);
        }
    }


}
