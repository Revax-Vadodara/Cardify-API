<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use App\Models\CardSharing;
use App\Models\DigitalCard;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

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

    /**
     * @OA\Post(
     *     path="/cards/update",
     *     tags={"Cards"},
     *     security={{"sanctum":{}}},
     *     summary="Update an existing digital business card",
     *     description="Allows the owner to modify the card’s template or custom JSON data.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"card_id"},
     *             @OA\Property(
     *                 property="card_id",
     *                 type="string",
     *                 format="uuid",
     *                 example="43590ed8-3785-4356-b3be-f61807cc71dd"
     *             ),
     *             @OA\Property(
     *                 property="template_id",
     *                 type="string",
     *                 format="uuid",
     *                 nullable=true,
     *                 example="ed662a64-6679-47dd-b238-2754665b36e7"
     *             ),
     *             @OA\Property(
     *                 property="custom_data",
     *                 type="array",
     *                 nullable=true,
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="label", type="string", example="Twitter"),
     *                     @OA\Property(property="value", type="string", example="https://twitter.com/you")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Card updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Card updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/DigitalCard")
     *         )
     *     ),
     *     @OA\Response(response=400, description="Forbidden — not your card"),
     *     @OA\Response(response=422, description="Validation Error"),
     *     @OA\Response(response=404, description="Card not found"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function update(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return ResponseHandler::unauthorized('Authentication required');
        }

        $validator = Validator::make($request->all(), [
            'card_id' => 'required|uuid|exists:digital_cards,card_id',
            'template_id' => 'nullable|uuid|exists:templates,template_id',
            'custom_data' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }
        $data = $validator->validated();

        try {
            $card = DigitalCard::where('card_id', $data['card_id'])->firstOrFail();

            if ($card->user_id !== $user->id) {
                return ResponseHandler::forbidden('You may only update your own cards');
            }

            $updates = [];
            if (isset($data['template_id'])) {
                $updates['template_id'] = $data['template_id'];
            }
            if (array_key_exists('custom_data', $data)) {
                $updates['custom_data'] = $data['custom_data'];
            }

            if (!empty($updates)) {
                $card->update($updates);
            }

            return ResponseHandler::success(
                'Card updated successfully',
                $card
            );

        } catch (ModelNotFoundException $e) {
            return ResponseHandler::notFound('Card not found');
        } catch (Throwable $e) {
            return ResponseHandler::serverError(
                'Failed to update card',
                ['message' => $e->getMessage(), 'line' => $e->getLine()]
            );
        }
    }

    /**
     * @OA\Get(
     *     path="/cards/{id}",
     *     tags={"Cards"},
     *     security={{"sanctum":{}}},
     *     summary="Retrieve a specific digital business card (with template)",
     *     description="Fetches the authenticated user’s own card by its UUID, including the template data.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Card UUID",
     *         @OA\Schema(type="string", format="uuid", example="3a07f425-4896-407e-b90c-4af55c2c56a4")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Card successfully retrieved",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Card retrieved"),
     *             @OA\Property(property="data", ref="#/components/schemas/DigitalCard")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden — not your card"),
     *     @OA\Response(response=404, description="Card not found"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function show(Request $request, string $id)
    {
        $user = $request->user();
        if (! $user) {
            return ResponseHandler::unauthorized('Authentication required');
        }

        $validator = Validator::make(['card_id' => $id], [
            'card_id' => 'required|uuid|exists:digital_cards,card_id',
        ]);
        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }

        try {
            $card = DigitalCard::with('template')
                ->where('card_id', $id)
                ->firstOrFail();

            if ($card->user_id !== $user->id) {
                return ResponseHandler::forbidden('You may only view your own cards');
            }

            return ResponseHandler::success('Card retrieved', $card);

        } catch (ModelNotFoundException $e) {
            return ResponseHandler::notFound('Card not found');
        } catch (Throwable $e) {
            return ResponseHandler::serverError(
                'Failed to retrieve card',
                ['message' => $e->getMessage(), 'line' => $e->getLine()]
            );
        }
    }


    /**
     * @OA\Get(
     *     path="/cards/mine",
     *     tags={"Cards"},
     *     security={{"sanctum":{}}},
     *     summary="List all cards created by the authenticated user (with template)",
     *     @OA\Response(
     *         response=200,
     *         description="A list of your cards with nested template",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Your cards"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/DigitalCard")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function mine(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return ResponseHandler::unauthorized(
                'You must be logged in to view your cards'
            );
        }

        try {
            $cards = DigitalCard::with('template')
                ->where('user_id', $user->id)
                ->get();

            return ResponseHandler::success('Your cards', $cards);

        } catch (Throwable $e) {
            return ResponseHandler::serverError(
                'Failed to retrieve your cards',
                [
                    'message' => $e->getMessage(),
                    'line'    => $e->getLine(),
                ]
            );
        }
    }

    /**
     * @OA\Get(
     *     path="/cards",
     *     tags={"Cards"},
     *     security={{"sanctum":{}}},
     *     summary="List all cards for the authenticated user",
     *     description="Returns all digital cards created by the current user, including each card’s template data.",
     *     @OA\Response(
     *         response=200,
     *         description="Your cards",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Your cards"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/DigitalCard")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return ResponseHandler::unauthorized('Authentication required');
        }

        try {
            $cards = DigitalCard::with('template')
                ->where('user_id', $user->id)
                ->get();

            return ResponseHandler::success('Your cards', $cards);

        } catch (Throwable $e) {
            return ResponseHandler::serverError(
                'Failed to list cards',
                [
                    'message' => $e->getMessage(),
                    'line'    => $e->getLine(),
                ]
            );
        }
    }

    /**
     * @OA\Get(
     *     path="/api/cards/public/{card_id}",
     *     tags={"Cards"},
     *     summary="View a shared card publicly",
     *     description="Fetches a card by its UUID and share token, if that share link is active.",
     *     @OA\Parameter(
     *         name="card_id",
     *         in="path",
     *         required=true,
     *         description="The UUID of the card",
     *         @OA\Schema(type="string", format="uuid", example="3a07f425-4896-407e-b90c-4af55c2c56a4")
     *     ),
     *     @OA\Parameter(
     *         name="share",
     *         in="query",
     *         required=true,
     *         description="The sharing_id token",
     *         @OA\Schema(type="string", format="uuid", example="618d29fd-78cd-4ebc-be83-21efe49a6ae4")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Public card retrieved",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Public card retrieved"),
     *             @OA\Property(property="data", ref="#/components/schemas/DigitalCard")
     *         )
     *     ),
     *     @OA\Response(response=400, description="Validation Error"),
     *     @OA\Response(response=404, description="Share link not found or inactive"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function showPublic(Request $request, string $card_id)
    {
        // Validate path + query
        $validator = Validator::make(
            ['card_id' => $card_id, 'share' => $request->query('share')],
            [
                'card_id' => 'required|uuid|exists:digital_cards,card_id',
                'share'   => 'required|uuid',
            ]
        );
        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }

        try {
            // Ensure the share record exists and is active
            CardSharing::where('sharing_id', $request->query('share'))
                ->where('card_id', $card_id)
                ->where('is_active', true)
                ->firstOrFail();

            // Load and return the card (with template)
            $card = DigitalCard::with('template')->findOrFail($card_id);

            return ResponseHandler::success('Public card retrieved', $card);

        } catch (ModelNotFoundException $e) {
            return ResponseHandler::notFound('Share link not found or inactive');
        } catch (Throwable $e) {
            return ResponseHandler::serverError(
                'Failed to retrieve public card',
                ['message' => $e->getMessage(), 'line' => $e->getLine()]
            );
        }
    }

}
