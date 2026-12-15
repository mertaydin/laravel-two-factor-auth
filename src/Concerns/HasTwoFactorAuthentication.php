<?php

declare(strict_types=1);

namespace MertAydin\\TwoFactorAuth\\Concerns;

use Illuminate\\Database\\Eloquent\\Relations\\HasOne;
use MertAydin\\TwoFactorAuth\\Models\\TwoFactorAuthentication as TwoFactorAuthenticationModel;

trait HasTwoFactorAuthentication
{
    public function twoFactorAuthentication(): HasOne
    {
        return $this->hasOne(TwoFactorAuthenticationModel::class, 'authenticatable_id')
            ->where('authenticatable_type', static::class);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return app(\\MertAydin\\TwoFactorAuth\\TwoFactorAuthentication::class)->enabled($this);
    }
}
