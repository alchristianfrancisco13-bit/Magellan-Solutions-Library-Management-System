<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'actor_user_id',
    'actor_name',
    'actor_role',
    'action',
    'subject_type',
    'subject_id',
    'subject_label',
    'description',
    'metadata',
])]
class ActivityLog extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /**
     * Get the user who performed this logged action.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * Persist an audit log entry for an administrative or system action.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public static function record(
        ?User $actor,
        string $action,
        string $subjectType,
        ?int $subjectId,
        string $subjectLabel,
        string $description,
        ?array $metadata = null,
    ): self {
        return self::create([
            'actor_user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'System',
            'actor_role' => $actor?->role?->value ?? 'system',
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}
