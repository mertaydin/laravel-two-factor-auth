<?php

declare(strict_types=1);

namespace MertAydin\TwoFactorAuth\Models;

use Illuminate\Database\Eloquent\Model;

class TwoFactorAuthentication extends Model
{
    protected $guarded = [];

    protected $casts = [
        'enabled_at' => 'datetime',
        'recovery_codes' => 'array',
    ];

    public function getTable(): string
    {
        return config('two-factor-auth.table', parent::getTable());
    }
}
