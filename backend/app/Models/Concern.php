<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Concern extends Model
{
    // ── Your existing schema uses auto-increment id() ─────────────────────
    // So we keep Laravel defaults: $primaryKey = 'id', $incrementing = true

    protected $fillable = [
        'user_id',       // student/teacher who submitted
        'title',
        'description',
        'category',
        'status',        // pending | assigned | in_progress | resolved | rejected
        'priority',      // low | medium | high
        'attachment',    // nullable file path
        'remarks',       // staff remarks — add this column via migration below
        'assigned_to',   // staff user id — add this column via migration below
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ─────────────────────────────────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * The student/teacher who submitted this concern.
     * Maps to your existing user_id column.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Alias — lets ConcernController call $concern->student
     * without breaking anything that already calls $concern->user
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The staff member assigned to handle this concern.
     * Uses assigned_to column (added via the new migration below).
     */
    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Comments/remarks thread on this concern.
     * Uses your existing Comment model.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}