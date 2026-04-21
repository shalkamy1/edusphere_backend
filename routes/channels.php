<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/**
 * Broadcasting Channel Authorization
 *
 * This file defines which users are allowed to join which channels.
 * Laravel Reverb + Laravel Echo both use this for private channel auth.
 *
 * Flutter uses the same Pusher auth mechanism, hitting:
 *   POST /broadcasting/auth
 * with the Bearer token (Sanctum) in the Authorization header.
 */

/*
|--------------------------------------------------------------------------
| Private Notification Channel
|--------------------------------------------------------------------------
|
| Channel: notifications.{userId}
|
| Only the authenticated user with the matching ID can subscribe.
| This ensures notifications are fully private — each user sees only theirs.
|
| React:   Echo.private(`notifications.${userId}`)
| Flutter: PusherPrivateChannel("private-notifications.${userId}")
|
*/
Broadcast::channel('notifications.{userId}', function (User $user, int $userId): bool {
    // Authorization check: the authenticated user's ID must match the channel's userId
    return (int) $user->id === (int) $userId;
});
