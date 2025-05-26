<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use App\Http\Controllers\Controller;
use App\Models\CardSharing;
use App\Models\DigitalCard;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class CardSharingController extends Controller
{
    public function __construct()
    {
        /*Do nothing*/
    }

    /**
     * @OA\Post(
     *     path="/api/cards/share",
     *     tags={"Cards"},
     *     security={{"sanctum":{}}},
     *     summary="Enable (or re-enable) sharing for an existing card",
     *     description="Idempotently creates or re-activates a share link for one of the user’s cards.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"card_id"},
     *             @OA\Property(property="card_id",    type="string", format="uuid", example="43590ed8-3785-4356-b3be-f61807cc71dd"),
     *             @OA\Property(property="shared_via", type="string", example="email", description="Optional. Channel for share tracking.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Share link is now active",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Share link enabled"),
     *             @OA\Property(property="data", ref="#/components/schemas/CardSharing")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden — not your card"),
     *     @OA\Response(response=404, description="Card not found"),
     *     @OA\Response(response=422, description="Validation Error"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function share(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return ResponseHandler::unauthorized('Authentication required');
        }

        $validator = Validator::make($request->all(), [
            'card_id'    => 'required|uuid|exists:digital_cards,card_id',
            'shared_via' => 'nullable|string|max:50',
        ]);
        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }
        $data = $validator->validated();

        try {
            $card = DigitalCard::findOrFail($data['card_id']);
            if ($card->user_id !== $user->id) {
                return ResponseHandler::forbidden('You may only share your own cards');
            }

            // Look for any existing share (even soft-deleted)
            $share = CardSharing::withTrashed()
                ->where('card_id', $card->card_id)
                ->orderBy('created_at', 'desc')
                ->first();

            // We’ll always rebuild the URL with the /api prefix:
            if ($share) {
                if ($share->trashed()) {
                    $share->restore();
                }
                $share->is_active = true;
                if (! empty($data['shared_via'])) {
                    $share->shared_via = $data['shared_via'];
                }

                // **Always** regenerate the link here:
                $share->share_link = url("/api/cards/public/{$card->card_id}")
                    . '?share=' . $share->sharing_id;

                $share->save();
                return ResponseHandler::success('Share link enabled', $share);
            }

            // No prior share: create a new one
            $sharingId = Str::uuid()->toString();
            $shareLink = url("/api/cards/public/{$card->card_id}")
                . '?share=' . $sharingId;

            $share = CardSharing::create([
                'sharing_id' => $sharingId,
                'card_id'    => $card->card_id,
                'share_link' => $shareLink,
                'shared_via' => $data['shared_via'] ?? null,
                'is_active'  => true,
            ]);

            return ResponseHandler::success('Share link enabled', $share);

        } catch (ModelNotFoundException $e) {
            return ResponseHandler::notFound('Card not found');
        } catch (Throwable $e) {
            return ResponseHandler::serverError(
                'Failed to enable share link',
                ['message' => $e->getMessage(), 'line' => $e->getLine()]
            );
        }
    }




}
