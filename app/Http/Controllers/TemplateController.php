<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use App\Models\Template;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class TemplateController
{

    public function __construct()
    {
        /*Do Nothing*/
    }

    /**
     * @OA\Post(
     *     path="/api/templates/create",
     *     operationId="storeTemplate",
     *     tags={"Templates"},
     *     summary="Create a new template",
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"template_name","business_type","design"},
     *             @OA\Property(property="template_name", type="string", example="Modern CV"),
     *             @OA\Property(property="business_type", type="string", example="Consulting"),
     *             @OA\Property(
     *                 property="design",
     *                 type="object",
     *                 description="Full JSON layout: colors, fonts, sections, etc.",
     *                 example={
     *                     "colors"={
     *                         "primary":"#0055AA",
     *                         "secondary":"#EEEEEE",
     *                         "text":"#222222"
     *                     },
     *                     "fonts"={
     *                         "heading"={"family":"Montserrat","size":"32px"},
     *                         "body"   ={"family":"Open Sans","size":"16px"}
     *                     },
     *                     "layout"={
     *                         {
     *                             "id":"hero",
     *                             "type":"hero",
     *                             "content"={
     *                                 "title":"John Doe",
     *                                 "subtitle":"Digital Transformation Consultant"
     *                             },
     *                             "style"={
     *                                 "backgroundImage":"https://example.com/hero.jpg",
     *                                 "textAlign":"center"
     *                             }
     *                         },
     *                         {
     *                             "id":"services",
     *                             "type":"list",
     *                             "content"={"Strategy Workshops","Process Automation","Cloud Migration"},
     *                             "style"={
     *                                 "columns":3,
     *                                 "iconSet":"check-circle"
     *                             }
     *                         }
     *                     }
     *                 }
     *             ),
     *             @OA\Property(property="template_type", type="string", example="one_pager")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Template created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Template created successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Template")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=422, description="Validation Error"),
     *     @OA\Response(response=500, description="Server error")
     * )
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->isSuperAdmin()) {
            return ResponseHandler::unauthorized('You must be logged in to create a template');
        }

        $validator = Validator::make($request->all(), [
            'template_name' => 'required|string|max:100|unique:templates,template_name',
            'business_type' => 'required|string|max:50',
            'design' => 'required|array',
            'layout' => 'required|array',
            'template_type' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }

        $data = $validator->validated();

        try {
            DB::beginTransaction();
            $template = Template::create([
                'template_name' => $data['template_name'],
                'business_type' => $data['business_type'],
                'design' => $data['design'],
                'layout' => $data['layout'],
                'template_type' => $data['template_type'] ?? null,
            ]);

            DB::commit();

            return ResponseHandler::success(
                'Template created successfully',
                $template,
                201
            );

        } catch (Throwable $e) {
            DB::rollBack();
            return ResponseHandler::serverError(
                'Failed to create template',
                ['exception' => $e->getMessage(),
                    'code' => $e->getCode()
                ]
            );
        }
    }

    /**
     * @OA\Get(
     *     path="/api/templates",
     *     operationId="listTemplates",
     *     tags={"Templates"},
     *     summary="List & filter templates",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="business_type",
     *         in="query",
     *         description="Filter by business type",
     *         @OA\Schema(type="string", example="Consulting")
     *     ),
     *     @OA\Parameter(
     *         name="template_type",
     *         in="query",
     *         description="Filter by template type",
     *         @OA\Schema(type="string", example="one_pager")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page",
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of templates",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Templates retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Template")
     *             ),
     *             @OA\Property(
     *                 property="meta",
     *                 type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="last_page", type="integer", example=3),
     *                 @OA\Property(property="per_page", type="integer", example=15),
     *                 @OA\Property(property="total", type="integer", example=45)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        $user = $request;
        if (!$user || !$user->isSuperAdmin()) {
            return ResponseHandler::unauthorized('You must be logged in to view this template');
        }

        $validator = Validator::make($request->all(), [
            'business_type' => 'sometimes|string|max:50',
            'template_type' => 'sometimes|string|max:20',
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }

        $filters = $validator->validated();

        try {

            $query = Template::query();

            if (!empty($filters['business_type'])) {
                $query->businessType($filters['business_type']);
            }
            if (!empty($filters['template_type'])) {
                $query->ofType($filters['template_type']);
            }

            $perPage = $filters['per_page'] ?? 15;
            $paginator = $query->recent()->paginate($perPage);

            $meta = [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ];

            return ResponseHandler::success(
                'Templates retrieved successfully',
                $paginator->items(),
                200,
                $meta
            );

        } catch (Throwable $e) {
            Log::error('Failed to list templates', [
                'error' => $e->getMessage(),
            ]);
            return ResponseHandler::serverError(
                'Failed to retrieve templates',
                ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * @OA\Get(
     *     path="/api/templates/{template_id}",
     *     operationId="getTemplate",
     *     tags={"Templates"},
     *     summary="Fetch one template",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="template_id",
     *         in="path",
     *         required=true,
     *         description="UUID of the template to fetch",
     *         @OA\Schema(type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440000")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Template details",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Template details"),
     *             @OA\Property(property="data", ref="#/components/schemas/Template")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(ref="#/components/schemas/Error")),
     *     @OA\Response(response=404, description="Not Found", @OA\JsonContent(ref="#/components/schemas/Error")),
     *     @OA\Response(response=500, description="Server Error", @OA\JsonContent(ref="#/components/schemas/Error"))
     * )
     */
    public function show(Request $request, $template_id)
    {

        if (!$request->user()) {
            return ResponseHandler::unauthorized('You must be logged in to view this template');
        }

        try {
            $template = Template::find($template_id);

            if (!$template) {
                return ResponseHandler::notFound('Template not found');
            }

            return ResponseHandler::success(
                'Template details',
                $template,
                200
            );

        } catch (Throwable $e) {
            Log::error('Failed to fetch template', [
                'template_id' => $template_id,
                'error' => $e->getMessage(),
            ]);

            return ResponseHandler::serverError(
                'Failed to retrieve template',
                ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * @OA\Post(
     *     path="/templates/update",
     *     tags={"Templates"},
     *     security={{"sanctum":{}}},
     *     summary="Update an existing template",
     *     description="Update the properties of an existing template identified by its UUID.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"template_id","template_name","business_type","design"},
     *             @OA\Property(
     *                 property="template_id",
     *                 type="string",
     *                 format="uuid",
     *                 example="550e8400-e29b-41d4-a716-446655440000"
     *             ),
     *             @OA\Property(
     *                 property="template_name",
     *                 type="string",
     *                 example="Modern CV Pro"
     *             ),
     *             @OA\Property(
     *                 property="business_type",
     *                 type="string",
     *                 example="Consulting"
     *             ),
     *             @OA\Property(
     *                 property="design",
     *                 type="object",
     *                 description="Design JSON blob",
     *                 example={
     *                     "colors"={"primary":"#0055AA","secondary":"#EEEEEE"},
     *                     "fonts"={
     *                         "heading"={"family":"Montserrat","size":"32px"},
     *                         "body"   ={"family":"Open Sans","size":"16px"}
     *                     }
     *                 }
     *             ),
     *             @OA\Property(
     *                 property="template_type",
     *                 type="string",
     *                 example="one_pager"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Template updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Template updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Template")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="You must be logged in to update a template")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Template not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Template not found")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to update template"),
     *             @OA\Property(property="meta", type="object")
     *         )
     *     )
     * )
     */
    public function update(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->isSuperAdmin()) {
            return ResponseHandler::unauthorized('You must be logged in as a super admin to update this template');
        }

        $validator = Validator::make($request->all(), [
            'template_id' => 'required|uuid|exists:templates,template_id',
            'template_name' => 'required|string|max:100|unique:templates,template_name,' . $request->input('template_id') . ',template_id',
            'business_type' => 'required|string|max:50',
            'design' => 'required|array',
            'layout' => 'required|array',
            'template_type' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }

        $data = $validator->validated();

        try {
            DB::beginTransaction();

            $template = Template::where('template_id', $data['template_id'])->firstOrFail();

            $template->update([
                'template_name'   => $data['template_name'],
                'business_type'   => $data['business_type'],
                'design'          => $data['design'],
                'layout'          => $data['layout'],
                'template_type'   => $data['template_type'] ?? null,
            ]);

            DB::commit();

            return ResponseHandler::success('Template updated successfully', $template);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return ResponseHandler::notFound('Template not found');
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseHandler::serverError('Failed to update template', [
                'message' => $e->getMessage(),
                'line'    => $e->getLine(),
                'exception' => get_class($e),
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/templates/delete",
     *     tags={"Templates"},
     *     security={{"sanctum":{}}},
     *     summary="Soft‐delete a template",
     *     description="Marks the specified template (and its dependent cards/websites) as deleted.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"template_id"},
     *             @OA\Property(
     *                 property="template_id",
     *                 type="string",
     *                 format="uuid",
     *                 example="550e8400-e29b-41d4-a716-446655440000"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Template deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Template deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="You must be logged in to delete a template")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Template not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Template not found")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to delete template"),
     *             @OA\Property(property="meta", type="object")
     *         )
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        $user = $request;
        if (!$user || !$user->isSuperAdmin()) {
            return ResponseHandler::unauthorized('You must be logged in to view this template');
        }

        $validator = Validator::make($request->all(), [
            'template_id' => 'required|uuid|exists:templates,template_id',
        ]);

        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }

        try {
            DB::beginTransaction();

            $template = Template::where('template_id', $request->input('template_id'))
                ->firstOrFail();

            $template->delete(); // soft-delete + cascades via your model boot()

            DB::commit();

            return ResponseHandler::success(
                'Template deleted successfully'
            );

        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return ResponseHandler::notFound('Template not found');

        } catch (Throwable $e) {
            DB::rollBack();
            return ResponseHandler::serverError(
                'Failed to delete template',
                [
                    'message'   => $e->getMessage(),
                    'line'      => $e->getLine(),
                    'exception' => get_class($e),
                ]
            );
        }
    }

    /**
     * @OA\Post(
     *     path="/templates/restore",
     *     tags={"Templates"},
     *     security={{"sanctum":{}}},
     *     summary="Restore a soft-deleted template",
     *     description="Restores the specified soft-deleted template along with its dependent cards and websites.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"template_id"},
     *             @OA\Property(
     *                 property="template_id",
     *                 type="string",
     *                 format="uuid",
     *                 example="550e8400-e29b-41d4-a716-446655440000"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Template restored successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Template restored successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Template")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="You must be logged in to restore a template")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Template not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Template not found")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to restore template"),
     *             @OA\Property(property="meta", type="object")
     *         )
     *     )
     * )
     */
    public function restore(Request $request)
    {

        $user = $request->user();
        if (! $user) {
            return ResponseHandler::unauthorized(
                'You must be logged in to restore a template'
            );
        }

        $validator = Validator::make($request->all(), [
            'template_id' => 'required|uuid|exists:templates,template_id',
        ]);
        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }

        try {
            DB::beginTransaction();

            $template = Template::withTrashed()
                ->where('template_id', $request->input('template_id'))
                ->firstOrFail();

            $template->restore();

            DB::commit();
            return ResponseHandler::success(
                'Template restored successfully',
                $template
            );

        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return ResponseHandler::notFound('Template not found');

        } catch (Throwable $e) {
            DB::rollBack();
            return ResponseHandler::serverError(
                'Failed to restore template',
                [
                    'message'   => $e->getMessage(),
                    'line'      => $e->getLine(),
                    'exception' => get_class($e),
                ]
            );
        }
    }


}
