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
     *     path="/api/cards/create",
     *     summary="Create a digital business card",
     *     tags={"Cards"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"template_id","custom_data"},
     *             @OA\Property(
     *                 property="template_id",
     *                 type="string",
     *                 format="uuid",
     *                 example="550e8400-e29b-41d4-a716-446655440000"
     *             ),
     *             @OA\Property(
     *                 property="custom_data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="label", type="string", example="LinkedIn"),
     *                     @OA\Property(property="value", type="string", example="https://linkedin.com/in/you")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Card created successfully"),
     *     @OA\Response(response=422, description="Validation Error"),
     *     @OA\Response(response=401, description="Unauthorized")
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

            $card->load('user.tenant');

            $response = [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'tenant' => $user->tenant
                        ? [
                            'id' => $user->tenant->id,
                            'name' => $user->tenant->name,
                            'domain' => $user->tenant->domain,
                        ]
                        : null,
                ],
                'card_id' => $card,
            ];

            return ResponseHandler::success(
                "Card successfully created",
                $response,
                201
            );

        } catch (\Exception $exception) {
            ResponseHandler::serverError("Server Error", [
                "exception" => $exception->getCode(),
                "code" => $exception->getCode()
            ]);
        }
    }
}
