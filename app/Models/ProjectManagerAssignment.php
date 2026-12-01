<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectManagerAssignment extends TenantModel
{
    use BelongsToCompany;

    protected $table = 'project_manager_assignments';

    protected $fillable = [
        'company_id',
        'project_id',
        'ticket_id',
        'project_manager_id',
        'assigned_by',
        'is_active',
        'reassignment_reason',
        'assigned_at',
        'ended_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'assigned_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
