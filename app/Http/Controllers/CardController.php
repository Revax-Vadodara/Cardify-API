<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use App\Models\DigitalCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CardController extends Controller
{
    public function __construct()
    {
        /*Do nothing*/
    }

    /**
     * @OA\Post(
     *     path="/cards/create",
     *     tags={"Cards"},
     *     security={{"sanctum":{}}},
     *     summary="Create a new digital business card",
     *     description="Creates a digital card for the authenticated user, storing any dynamic custom data (e.g. social links, services).",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"template_id","custom_data"},
     *             @OA\Property(
     *                 property="template_id",
     *                 type="string",
     *                 format="uuid",
     *                 example="ed662a64-6679-47dd-b238-2754665b36e7"
     *             ),
     *             @OA\Property(
     *                 property="custom_data",
     *                 type="array",
     *                 description="An array of user-defined key/value pairs",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="label", type="string", example="LinkedIn"),
     *                     @OA\Property(property="value", type="string", example="https://linkedin.com/in/you")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Card successfully created",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Card successfully created"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="user",
     *                     type="object",
     *                     @OA\Property(property="id", type="string", format="uuid", example="8ce7e6a7-395f-46cf-b41a-c79c3a335d1f"),
     *                     @OA\Property(property="name", type="string", example="Alok Rathava"),
     *                     @OA\Property(
     *                         property="tenant",
     *                         type="object",
     *                         nullable=true,
     *                         @OA\Property(property="id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440000"),
     *                         @OA\Property(property="name", type="string", example="Acme Corporation"),
     *                         @OA\Property(property="domain", type="string", example="acme.com")
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="card",
     *                     type="object",
     *                     @OA\Property(property="card_id", type="string", format="uuid", example="43590ed8-3785-4356-b3be-f61807cc71dd"),
     *                     @OA\Property(property="user_id", type="string", format="uuid", example="8ce7e6a7-395f-46cf-b41a-c79c3a335d1f"),
     *                     @OA\Property(property="template_id", type="string", format="uuid", example="ed662a64-6679-47dd-b238-2754665b36e7"),
     *                     @OA\Property(
     *                         property="custom_data",
     *                         type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="label", type="string", example="LinkedIn"),
     *                             @OA\Property(property="value", type="string", example="https://linkedin.com/in/you")
     *                         )
     *                     ),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2025-05-11T13:19:07Z"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-05-11T13:19:07Z")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation Error", @OA\JsonContent(
     *         @OA\Property(property="success", type="boolean", example=false),
     *         @OA\Property(property="message", type="string", example="Validation Error"),
     *         @OA\Property(property="errors", type="object")
     *     )),
     *     @OA\Response(response=500, description="Server Error", @OA\JsonContent(
     *         @OA\Property(property="success", type="boolean", example=false),
     *         @OA\Property(property="message", type="string", example="Server Error"),
     *         @OA\Property(property="meta", type="object")
     *     ))
     * )
     */
    public function create(Request $request)
    {
        try {
            $user = $request->user();

            $validator = Validator::make($request->all(), [
                'template_id' => 'required|uuid|exists:templates,template_id',
                'custom_data' => 'required|array',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $payload = $validator->validated();

            $card = DigitalCard::create([
                'user_id' => $user->id,
                'template_id' => $payload['template_id'],
                'custom_data' => $payload['custom_data'],
            ]);

            // build the top-level user block
            $userBlock = [
                'id' => $user->id,
                'name' => $user->name,
                'tenant' => $user->tenant
                    ? [
                        'id' => $user->tenant->id,
                        'name' => $user->tenant->name,
                        'domain' => $user->tenant->domain,
                    ]
                    : null,
            ];

            $cardBlock = [
                'card_id' => $card->card_id,
                'user_id' => $card->user_id,
                'template_id' => $card->template_id,
                'custom_data' => $card->custom_data,
                'created_at' => $card->created_at->toIso8601String(),
                'updated_at' => $card->updated_at->toIso8601String(),
            ];

            return ResponseHandler::success(
                'Card successfully created',
                [
                    'user' => $userBlock,
                    'card' => $cardBlock,
                ],
                201
            );

        } catch (\Exception $e) {
            return ResponseHandler::serverError('Server Error', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
            ]);
        }
    }

}
