<?php

declare(strict_types=1);

namespace MertAydin\TwoFactorAuth\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphOne;
use MertAydin\TwoFactorAuth\Models\TwoFactorAuthentication as TwoFactorAuthenticationModel;

trait HasTwoFactorAuthentication
{
    public function twoFactorAuthentication(): MorphOne
    {
        return $this->morphOne(TwoFactorAuthenticationModel::class, 'authenticatable');
    }

    public function hasTwoFactorEnabled(): bool
    {
        return app(\MertAydin\TwoFactorAuth\TwoFactorAuthentication::class)->enabled($this);
    }
}
