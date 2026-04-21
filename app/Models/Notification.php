<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * EduSphere Notification Model
 *
 * Represents a single in-app notification stored in the database.
 * This model is intentionally separate from Laravel's built-in notifications
 * so we have full control over the schema and can keep it Flutter-compatible.
 *
 * @property int         $id
 * @property int         $user_id
 * @property string      $type
 * @property string      $title
 * @property string      $body
 * @property array|null  $data
 * @property string|null $read_at
 * @property string      $created_at
 */
class Notification extends Model
{
    use HasFactory;

    // We use a custom table name to avoid conflict with any potential
    // Laravel default notifications table
    protected $table = 'edusphere_notifications';

    // No updated_at — notifications are immutable after creation
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'body',
        'data',
        'read_at',
        'created_at',
    ];

    protected $casts = [
        'data'       => 'array',    // Auto decode JSON <-> PHP array
        'read_at'    => 'datetime', // Carbon instance when set
        'created_at' => 'datetime',
    ];

    // ── Notification Type Constants ───────────────────────────────────────────
    // Use these constants everywhere to avoid typos in type strings
    const TYPE_COURSE_ENROLLED = 'course_enrolled';
    const TYPE_GRADE_PUBLISHED = 'grade_published';
    const TYPE_ANNOUNCEMENT    = 'announcement';
    const TYPE_CHAT_MESSAGE    = 'chat_message';
    const TYPE_RECOMMENDATION  = 'recommendation';
    const TYPE_AT_RISK_ALERT   = 'at_risk_alert';

    // ── Relationships ─────────────────────────────────────────────────────────

    /**
     * The user who owns this notification.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Query Scopes ──────────────────────────────────────────────────────────

    /**
     * Scope: only unread notifications (read_at IS NULL).
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    /**
     * Scope: only read notifications (read_at IS NOT NULL).
     */
    public function scopeRead(Builder $query): Builder
    {
        return $query->whereNotNull('read_at');
    }

    /**
     * Scope: filter by notification type.
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Check if this notification has been read.
     */
    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    /**
     * Mark this notification as read right now.
     * Returns true if it was actually updated (was unread before).
     */
    public function markAsRead(): bool
    {
        if ($this->isRead()) {
            return false;
        }

        $this->read_at = now();
        $this->save();

        return true;
    }

    /**
     * Prepare the model for JSON serialization.
     * Ensures read_at is returned as ISO string (for Flutter/React consistency).
     */
    public function toArray(): array
    {
        $array = parent::toArray();

        // Format read_at as ISO string (or null)
        $array['read_at'] = $this->read_at?->toIso8601String();

        // Format created_at as ISO string
        $array['created_at'] = $this->created_at?->toIso8601String();

        return $array;
    }
}
