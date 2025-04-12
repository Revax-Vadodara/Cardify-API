<?php

namespace App\Http\Controllers;

use App\Models\Feature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Helpers\ResponseHandler;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use SebastianBergmann\Diff\Exception;

/**
 * @OA\Tag(name="Features")
 * description="API Endpoints for adding features for the Cardify/Webify."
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
    public function createFeature(Request $request): JsonResponse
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
    public function getAllFeatures(Request $request): JsonResponse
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
    public function getFeatureById(Request $request, string $id): JsonResponse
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
    public function updateFeature(Request $request): JsonResponse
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

    /**
     * @OA\Post(
     *     path="/api/features/delete",
     *     summary="Soft-delete a feature by ID",
     *     description="Marks a feature as deleted (soft delete). Only Super Admins can perform this action.",
     *     operationId="softDeleteFeature",
     *     tags={"Features"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"featureId"},
     *             @OA\Property(property="featureId", type="string", format="uuid", example="feature-uuid-1")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Feature soft-deleted successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Feature deleted (soft-deleted) successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="deleted_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=404,
     *         description="Feature not found or already deleted.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Feature not found or already deleted.")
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
     *             @OA\Property(property="message", type="string", example="Failed to delete feature."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function softDeleteFeature(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can delete features.");
            }

            $validator = Validator::make($request->all(), [
                'featureId' => 'required|uuid|exists:features,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $feature = Feature::where('id', $request->featureId)
                ->whereNull('deleted_at')
                ->first();

            if (!$feature) {
                return ResponseHandler::notFound("Feature not found or already deleted.");
            }

            $feature->delete();

            return ResponseHandler::success("Feature deleted (soft-deleted) successfully.", [
                'id' => $feature->id,
                'name' => $feature->name,
                'deleted_at' => now()->toIso8601String(),
            ]);

        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to delete feature.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/features/restore",
     *     summary="Restore a soft-deleted feature",
     *     description="Restores a feature that was previously soft-deleted. Only Super Admins can perform this action.",
     *     operationId="restoreFeature",
     *     tags={"Features"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"featureId"},
     *             @OA\Property(property="featureId", type="string", format="uuid", example="feature-uuid-1")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Feature restored successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Feature restored successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="deleted_at", type="string", nullable=true)
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=404,
     *         description="Feature not found or not soft-deleted.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Feature not found or not soft-deleted.")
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
     *             @OA\Property(property="message", type="string", example="Failed to restore feature."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function restoreFeature(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Unauthorized. Only Super Admins can restore features.");
            }

            $validator = Validator::make($request->all(), [
                'featureId' => 'required|uuid|exists:features,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $feature = Feature::withTrashed()
                ->where('id', $request->featureId)
                ->whereNotNull('deleted_at')
                ->first();

            if (!$feature) {
                return ResponseHandler::notFound("Feature not found or not soft-deleted.");
            }

            $feature->restore();

            return ResponseHandler::success("Feature restored successfully.", [
                'id' => $feature->id,
                'name' => $feature->name,
                'deleted_at' => null
            ]);
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to restore feature.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/features/permissions/assign",
     *     summary="Assign permissions to a feature",
     *     description="Assigns one or more permissions to a feature using the feature_has_permissions pivot table. Only accessible by Super Admins.",
     *     operationId="assignPermissionsToFeature",
     *     tags={"Features", "Permissions"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"feature_id", "permission_ids"},
     *             @OA\Property(property="feature_id", type="string", format="uuid", example="2ee21529-8b4e-496f-bcc8-8b00ce34a069"),
     *             @OA\Property(
     *                 property="permission_ids",
     *                 type="array",
     *                 @OA\Items(type="string", format="uuid", example="b606bbb9-bc24-4ac6-8918-5f394f719320")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Permissions assigned to feature successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Permissions assigned to feature successfully."),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="string", format="uuid", example="b606bbb9-bc24-4ac6-8918-5f394f719320"),
     *                     @OA\Property(property="name", type="string", example="cards:create"),
     *                     @OA\Property(property="description", type="string", example="Permission to create business cards"),
     *                     @OA\Property(property="condition_label", type="string", example="User must be the owner of the card"),
     *                     @OA\Property(property="is_dynamic", type="boolean", example=true),
     *                     @OA\Property(property="condition_expression", type="string", example="user.id == resource.owner_id"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2025-04-06T02:52:49.000000Z"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-04-06T04:40:47.000000Z"),
     *                     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true),
     *                     @OA\Property(property="pivot", type="object",
     *                         @OA\Property(property="feature_id", type="string", format="uuid"),
     *                         @OA\Property(property="permission_id", type="string", format="uuid"),
     *                         @OA\Property(property="created_at", type="string", format="date-time"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time")
     *                     )
     *                 )
     *             ))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized access.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Only Super Admins can assign permissions to features.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=404,
     *         description="Feature not found or soft-deleted.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Feature not found or soft-deleted.")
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
     *         description="Server error while assigning permissions.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to assign permissions to feature."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function assignPermissions(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Only Super Admins can assign permissions to features.");
            }

            $validator = Validator::make($request->all(), [
                'feature_id' => 'required|uuid|exists:features,id',
                'permission_ids' => 'required|array|min:1',
                'permission_ids.*' => 'uuid|exists:permissions,id',
            ]);

            $feature = Feature::where('id', $request->feature_id)
                ->whereNull('deleted_at')
                ->first();

            if (!$feature) {
                return ResponseHandler::notFound("Feature not found or soft-deleted.");
            }

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $feature = Feature::where('id', $request->feature_id)
                ->whereNull('deleted_at')
                ->first();

            if (!$feature) {
                return ResponseHandler::notFound("Feature not found or soft-deleted.");
            }

            $feature->permissions()->syncWithoutDetaching($request->permission_ids);

            return ResponseHandler::success("Permissions assigned to feature successfully.", [$feature->permissions]);
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to assign permissions to feature.", [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/features/permissions/revoke",
     *     summary="Revoke permissions from a feature",
     *     description="Detaches one or more permissions from a feature. Only Super Admins can perform this action.",
     *     operationId="revokePermissionsFromFeature",
     *     tags={"Features", "Permissions"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"feature_id", "permission_ids"},
     *             @OA\Property(property="feature_id", type="string", format="uuid", example="2ee21529-8b4e-496f-bcc8-8b00ce34a069"),
     *             @OA\Property(
     *                 property="permission_ids",
     *                 type="array",
     *                 @OA\Items(type="string", format="uuid", example="b606bbb9-bc24-4ac6-8918-5f394f719320")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Permissions revoked from feature successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Permissions revoked from feature successfully.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized access",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Only Super Admins can revoke permissions from features.")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=404,
     *         description="Feature not found or soft-deleted",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Feature not found or soft-deleted.")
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
     *         description="Server error while revoking permissions",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to revoke permissions from feature."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function revokePermissions(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isSuperAdmin()) {
                return ResponseHandler::unauthorized("Only Super Admins can revoke permissions from features.");
            }

            $validator = Validator::make($request->all(), [
                'feature_id' => 'required|uuid|exists:features,id',
                'permission_ids' => 'required|array|min:1',
                'permission_ids.*' => 'uuid|exists:permissions,id',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $feature = Feature::where('id', $request->feature_id)
                ->whereNull('deleted_at')
                ->first();

            if (!$feature) {
                return ResponseHandler::notFound("Feature not found or soft-deleted.");
            }

            $feature->permissions()->detach($request->permission_ids);

            return ResponseHandler::success("Permissions revoked from feature successfully.");
        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to revoke permissions from feature.", [
                'exception' => $e->getMessage()
            ]);
        }
    }


    /**
     * @OA\Post(
     *     path="/api/feature/check-access",
     *     summary="Check if the authenticated user has access to a feature and required permissions",
     *     description="Validates subscription-based access to the feature and matches required permissions against user's effective permissions (role/user).",
     *     operationId="checkFeatureAccess",
     *     tags={"Features"},
     *     security={{"sanctum": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"feature_id", "required_permissions"},
     *             @OA\Property(property="feature_id", type="string", format="uuid", example="uuid-of-feature"),
     *             @OA\Property(
     *                 property="required_permissions",
     *                 type="array",
     *                 @OA\Items(type="string", example="cards:create")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="User has access to feature and permissions",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User has access to feature and permissions."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="feature_id", type="string", format="uuid"),
     *                 @OA\Property(property="permissions", type="array", @OA\Items(type="string"))
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Access denied. User does not have required permissions for this feature.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - Invalid subscription access",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Access denied. Subscription does not grant access to this feature.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Feature not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Feature not found.")
     *         )
     *     )
     * )
     */
    public function checkFeatureAccess(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $validator = Validator::make($request->all(), [
                'feature_id' => 'required|uuid|exists:features,id',
                'required_permissions' => 'required|array|min:1',
                'required_permissions.*' => 'required|string',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $feature = Feature::where('id', $request->feature_id)
                ->whereNull('deleted_at')
                ->first();

            if (!$feature) {
                return ResponseHandler::notFound("Feature not found.");
            }

            // Check plan_features: if user's subscription_id grants access to this feature
            $hasAccess = \DB::table('plan_features')
                ->join('users', 'users.subscription_id', '=', 'plan_features.plan_id')
                ->where('users.id', $user->id)
                ->where('plan_features.feature_id', $request->feature_id)
                ->exists();

            if (!$hasAccess) {
                return ResponseHandler::unauthorized("Access denied. Subscription does not grant access to this feature.");
            }

            // Fetch required permission IDs
            $permissionIds = Permission::whereIn('name', $request->required_permissions)
                ->pluck('id', 'name');

            if ($permissionIds->isEmpty()) {
                return ResponseHandler::error("None of the requested permissions are recognized.");
            }

            // Get all user permissions (direct + role based)
            $directPermissions = \DB::table('model_has_permissions')
                ->where('model_id', $user->id)
                ->where('model_type', User::class)
                ->pluck('permission_id');

            $roleIds = \DB::table('model_has_roles')
                ->where('model_id', $user->id)
                ->where('model_type', User::class)
                ->pluck('role_id');

            $rolePermissions = \DB::table('role_has_permissions')
                ->whereIn('role_id', $roleIds)
                ->pluck('permission_id');

            $userPermissionIds = $directPermissions->merge($rolePermissions)->unique();

            // Check which permission IDs are assigned to this feature
            $featurePermissionIds = \DB::table('feature_has_permissions')
                ->where('feature_id', $feature->id)
                ->pluck('permission_id');

            // Final match
            $allowedPermissionNames = [];

            foreach ($permissionIds as $name => $id) {
                if ($featurePermissionIds->contains($id) && $userPermissionIds->contains($id)) {
                    $allowedPermissionNames[] = $name;
                }
            }

            if (empty($allowedPermissionNames)) {
                return ResponseHandler::forbidden("Access denied. User does not have required permissions for this feature.");
            }

            return ResponseHandler::success("User has access to feature and permissions.", [
                'feature_id' => $feature->id,
                'permissions' => $allowedPermissionNames
            ]);

        } catch (\Exception $e) {
            return ResponseHandler::serverError("Failed to check feature access.", [
                'exception' => $e->getMessage()
            ]);
        }
    }


}
