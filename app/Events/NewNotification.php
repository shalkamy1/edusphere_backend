<?php

namespace App\Events;

use App\Models\Notification;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * NewNotification Event
 *
 * Broadcasts a notification to a specific user's private WebSocket channel.
 * This event is compatible with both:
 *   ✅ Laravel Reverb  (backend WebSocket server)
 *   ✅ Laravel Echo    (React frontend listener)
 *   ✅ pusher_channels_flutter (Flutter listener — same Pusher protocol)
 *
 * Channel naming: notifications.{userId}
 * Authorization: defined in routes/channels.php
 */
class NewNotification implements ShouldBroadcastNow

{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The notification being broadcast.
     * Public properties are automatically included in the broadcast payload.
     */
    public Notification $notification;

    /**
     * Create a new event instance.
     *
     * @param Notification $notification The DB notification record to broadcast
     */
    public function __construct(Notification $notification)
    {
        $this->notification = $notification;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * Private channel = only authenticated users can subscribe.
     * Flutter uses: PusherPrivateChannel("notifications.{userId}")
     * React uses:   Echo.private(`notifications.${userId}`)
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("notifications.{$this->notification->user_id}"),
        ];
    }

    /**
     * The event name that listeners subscribe to.
     * React:   .listen('.NewNotification', callback)
     * Flutter: channel.bind('NewNotification', callback)
     *
     * Note: Pusher protocol prefixes class-based events with the namespace —
     * we override broadcastAs() to use a clean name.
     */
    public function broadcastAs(): string
    {
        return 'NewNotification';
    }

    /**
     * Data payload sent to the client.
     *
     * This is the UNIFIED payload format used by React and Flutter:
     * {
     *   "id":         1,
     *   "type":       "grade_published",
     *   "title":      "Grade Published",
     *   "body":       "Your MATH301 Midterm grade is now available.",
     *   "data":       { "course_id": 5, "grade": 95 },
     *   "read_at":    null,
     *   "created_at": "2026-04-20T02:38:00+00:00"
     * }
     */
    public function broadcastWith(): array
    {
        return [
            'id'         => $this->notification->id,
            'type'       => $this->notification->type,
            'title'      => $this->notification->title,
            'body'       => $this->notification->body,
            'data'       => $this->notification->data ?? [],
            'read_at'    => $this->notification->read_at?->toIso8601String(),
            'created_at' => $this->notification->created_at?->toIso8601String(),
        ];
    }

    /**
     * Use the default queue for broadcasting.
     * Since QUEUE_CONNECTION=database, this queues the broadcast job in DB.
     */
    public function broadcastQueue(): string
    {
        return 'default';
    }
}
