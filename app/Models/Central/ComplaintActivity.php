<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintActivity extends Model
{
    protected $connection = 'central';
    protected $table = 'complaint_activities';

    protected $fillable = [
        'complaint_id',
        'actor_type',
        'actor_id',
        'actor_name',
        'action',
        'previous_value',
        'new_value',
        'description',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(CompanyComplaint::class, 'complaint_id');
    }

    public static function log(
        int $complaintId,
        string $action,
        string $actorName,
        string $actorType = 'system',
        ?int $actorId = null,
        ?string $prevVal = null,
        ?string $newVal = null,
        ?string $description = null
    ): self {
        return static::create([
            'complaint_id'   => $complaintId,
            'actor_type'     => \Illuminate\Support\Str::limit($actorType, 50, ''),
            'actor_id'       => $actorId,
            'actor_name'     => \Illuminate\Support\Str::limit($actorName ?: 'System', 150, ''),
            'action'         => \Illuminate\Support\Str::limit($action, 100, ''),
            'previous_value' => $prevVal !== null ? \Illuminate\Support\Str::limit($prevVal, 255, '') : null,
            'new_value'      => $newVal !== null ? \Illuminate\Support\Str::limit($newVal, 255, '') : null,
            'description'    => $description,
        ]);
    }
}
