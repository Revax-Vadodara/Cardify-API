<?php

namespace App\Helpers;

class ResponseHandler
{
    /**
     * Success response format.
     */
    public static function success($message, $data = [], $statusCode = 200)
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
    public static function error($message, $errors = [], $statusCode = 400)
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
    public static function validationError($errors)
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
    public static function unauthorized($message = "Unauthorized")
    {
        return response()->json([
            'success' => false,
            'message' => $message
        ], 401);
    }

    /**
     * Forbidden access response.
     */
    public static function forbidden($message = "Forbidden")
    {
        return response()->json([
            'success' => false,
            'message' => $message
        ], 403);
    }

    /**
     * Not Found response.
     */
    public static function notFound($message = "Resource not found")
    {
        return response()->json([
            'success' => false,
            'message' => $message
        ], 404);
    }

    /**
     * Server error response.
     */
    public static function serverError($message = "Something went wrong", $errors = [])
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], 500);
    }
}
