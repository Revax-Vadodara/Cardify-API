<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        if (!$user) {
            return ResponseHandler::unauthorized('You must be logged in to create a template');
        }

        $validator = Validator::make($request->all(), [
            'template_name' => 'required|string|max:100|unique:templates,template_name',
            'business_type' => 'required|string|max:50',
            'design' => 'required|array',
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
}
