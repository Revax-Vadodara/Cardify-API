<?php

return [
    /*'super_admin_role' => env('SUPER_ADMIN_ROLE', 'super_admin'),*/

    /*
   |--------------------------------------------------------------------------
   | Default Roles
   |--------------------------------------------------------------------------
   |
   | These are default role names used in authorization checks.
   | It's safer to use names than UUIDs in policy checks.
   |
   */

    'super_admin_role' => 'super_admin',
    'tenant_admin_role' => 'tenant_admin',
    'user_role' => 'user',
    'viewer_role' => 'viewer',
];
