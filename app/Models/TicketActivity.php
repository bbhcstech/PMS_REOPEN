<?php

namespace App\Models;

use App\Models\TenantModel;

use Illuminate\Database\Eloquent\Model;

class TicketActivity extends TenantModel
{
    protected $table = 'ticket_activities';

    protected $fillable = [
        'ticket_id',
        'project_id',
        'user_id',
        'assigned_to',
        'channel_id',
        'group_id',
        'type_id',
        'status',
        'priority',
        'type',
        'content',
        'is_client_visible',
    ];

    protected $casts = [
        'is_client_visible' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
