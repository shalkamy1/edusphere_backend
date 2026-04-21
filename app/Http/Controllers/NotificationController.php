<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * NotificationController
 *
 * Handles all REST API operations for the EduSphere notification system.
 * All routes are protected by auth:sanctum middleware.
 *
 * Routes (defined in routes/api.php):
 *   GET    /api/v1/notifications               → index()          Paginated list
 *   GET    /api/v1/notifications/unread-count  → unreadCount()    Badge count
 *   POST   /api/v1/notifications/{id}/read     → markRead()       Mark one as read
 *   POST   /api/v1/notifications/read-all      → markAllRead()    Mark all as read
 *   DELETE /api/v1/notifications/{id}          → destroy()        Delete a notification
 */
class NotificationController extends Controller
{
    /**
     * GET /api/v1/notifications
     *
     * Returns a paginated list of notifications for the authenticated user.
     * Newest notifications first.
     *
     * Query params:
     *   ?page=1        Pagination page (default: 1)
     *   ?unread=true   Filter: only unread notifications
     *
     * Response shape:
     * {
     *   "success": true,
     *   "data": {
     *     "notifications": [ ...items ],
     *     "unread_count": 5,
     *     "pagination": { "current_page": 1, "last_page": 3, "total": 42, "per_page": 15 }
     *   }
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Notification::where('user_id', $user->id)
                             ->orderByDesc('created_at');

        // Optional filter: show only unread
        if ($request->boolean('unread')) {
            $query->unread();
        }

        // 15 per page, as per the spec
        $paginated = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => [
                'notifications' => $paginated->items(),
                'unread_count'  => Notification::where('user_id', $user->id)->unread()->count(),
                'pagination'    => [
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'total'        => $paginated->total(),
                    'per_page'     => $paginated->perPage(),
                ],
            ],
        ]);
    }

    /**
     * GET /api/v1/notifications/unread-count
     *
     * Returns only the unread count — used by the bell badge.
     * Lightweight endpoint so the frontend can poll efficiently.
     *
     * Response: { "success": true, "data": { "count": 7 } }
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = Notification::where('user_id', $request->user()->id)
                             ->unread()
                             ->count();

        return response()->json([
            'success' => true,
            'data'    => ['count' => $count],
        ]);
    }

    /**
     * POST /api/v1/notifications/{id}/read
     *
     * Mark a specific notification as read.
     * Only the notification owner can do this.
     *
     * Response: { "success": true, "message": "Marked as read" }
     */
    public function markRead(Request $request, int $id): JsonResponse
    {
        $notification = Notification::where('id', $id)
                                    ->where('user_id', $request->user()->id)
                                    ->firstOrFail();

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
        ]);
    }

    /**
     * POST /api/v1/notifications/read-all
     *
     * Mark ALL of the authenticated user's unread notifications as read.
     *
     * Response: { "success": true, "message": "5 notifications marked as read." }
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $updated = Notification::where('user_id', $request->user()->id)
                               ->unread()
                               ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => "{$updated} notification(s) marked as read.",
            'data'    => ['updated_count' => $updated],
        ]);
    }

    /**
     * DELETE /api/v1/notifications/{id}
     *
     * Permanently delete a single notification.
     * Only the notification owner can delete it.
     *
     * Response: { "success": true, "message": "Notification deleted." }
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $notification = Notification::where('id', $id)
                                    ->where('user_id', $request->user()->id)
                                    ->firstOrFail();

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted.',
        ]);
    }
}
