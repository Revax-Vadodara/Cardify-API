<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Helpers\ResponseHandler;
use Illuminate\Support\Facades\Validator;

class PermissionController extends Controller
{
    /**
     * Create a new permission
     */
    public function createPermission(Request $request)
    {
        // To be implemented
    }

    /**
     * Assign permissions to roles
     */
    public function assignPermission(Request $request)
    {
        // To be implemented
    }

    /**
     * Revoke permissions from roles
     */
    public function revokePermission(Request $request)
    {
        // To be implemented
    }

    /**
     * Retrieve all permissions within a tenant
     */
    public function listPermissions()
    {
        // To be implemented
    }
}
