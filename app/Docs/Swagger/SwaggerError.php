<?php

namespace App\Docs\Swagger;

/**
 * @OA\Schema(
 *   schema="Error",
 *   title="Error response",
 *   description="Standard error response format",
 *   @OA\Property(
 *     property="success",
 *     type="boolean",
 *     example=false
 *   ),
 *   @OA\Property(
 *     property="message",
 *     type="string",
 *     example="Validation Error"
 *   ),
 *   @OA\Property(
 *     property="errors",
 *     type="object",
 *     description="Field-specific error messages",
 *     additionalProperties=@OA\Schema(
 *       type="array",
 *       @OA\Items(type="string")
 *     )
 *   ),
 *   @OA\Property(
 *     property="meta",
 *     type="object",
 *     description="Optional metadata"
 *   )
 * )
 */
class SwaggerError
{
}
