<?php

return [
    /*
    |--------------------------------------------------------------------------
    | System Roles
    |--------------------------------------------------------------------------
    |
    | These roles are considered "system" roles and cannot be modified or
    | deleted through the API. They are seeded during initial setup.
    |
    */

    'system_roles' => [
        'admin',
        'student',
        'faculty_member',
        'student_affair',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Role
    |--------------------------------------------------------------------------
    |
    | The default role assigned to newly registered users.
    |
    */

    'default_role' => 'student',
];
