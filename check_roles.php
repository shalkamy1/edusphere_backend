<?php
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'mohamed.dabour@faculty.edusphere.com')->first();
$roles = $user ? $user->roles->pluck('name')->toArray() : 'User not found';

echo collect([
    'email' => 'mohamed.dabour@faculty.edusphere.com',
    'user_exists' => (bool)$user,
    'roles' => $roles
])->toJson(JSON_PRETTY_PRINT);

$admin = App\Models\User::where('email', 'admin@edusphere.com')->first();
echo "\n";
echo collect([
    'email' => 'admin@edusphere.com',
    'user_exists' => (bool)$admin,
    'roles' => $admin ? $admin->roles->pluck('name')->toArray() : 'User not found'
])->toJson(JSON_PRETTY_PRINT);
