<?php

namespace App\Models;

use App\Models\TenantModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanySetting extends TenantModel
{
    use HasFactory;

    protected $fillable = [
        'company_name',
        'company_email',
        'company_phone',
        'company_website',
        'company_location',
        'company_latitude',
        'company_longitude',
        'company_logo',
    ];

    protected $casts = [
        'company_latitude' => 'float',
        'company_longitude' => 'float',
    ];
}
