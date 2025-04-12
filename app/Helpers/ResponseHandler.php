<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ResponseHandler
{
    /**
     * Success response format.
     */
    public static function success($message, $data = [], $statusCode = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], $statusCode);
    }

    /**
     * Error response format.
     */
    public static function error($message, $errors = [], $statusCode = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], $statusCode);
    }

    /**
     * Validation error format.
     */
    public static function validationError($errors): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Validation Error',
            'errors' => $errors
        ], 422);
    }

    /**
     * Unauthorized access response.
     */
    public static function unauthorized($message = "Unauthorized"): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message
        ], 401);
    }

    /**
     * Forbidden access response.
     */
    public static function forbidden($message = "Forbidden"): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message
        ], 403);
    }

    /**
     * Not Found response.
     */
    public static function notFound($message = "Resource not found"): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message
        ], 404);
    }

    /**
     * Server error response.
     */
    public static function serverError($message = "Something went wrong", $errors = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], 500);
    }
}
