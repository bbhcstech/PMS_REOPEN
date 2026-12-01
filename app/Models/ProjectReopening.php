<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectReopening extends TenantModel
{
    use BelongsToCompany;

    protected $table = 'project_reopenings';

    protected $fillable = [
        'company_id',
        'project_id',
        'ticket_id',
        'reopen_cycle_number',
        'status',
        'previous_status',
        'previous_completion_percent',
        'previous_completed_at',
        'reason',
        'approved_by',
        'approved_by_role',
        'approved_at',
        'closed_by',
        'closed_at',
        'closure_notes',
    ];

    protected $casts = [
        'reopen_cycle_number' => 'integer',
        'previous_completion_percent' => 'integer',
        'previous_completed_at' => 'datetime',
        'approved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
