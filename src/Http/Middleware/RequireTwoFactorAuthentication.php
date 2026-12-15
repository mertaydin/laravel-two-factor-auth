<?php

declare(strict_types=1);

namespace MertAydin\TwoFactorAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use MertAydin\TwoFactorAuth\TwoFactorAuthentication;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactorAuthentication
{
    public function __construct(private readonly TwoFactorAuthentication $twoFactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $this->twoFactor->enabled($user)) {
            $passedFor = $request->session()->get('two_factor_auth_passed_for');

            if ((string) $passedFor !== (string) $user->getAuthIdentifier()) {
                return redirect()->route(config('two-factor-auth.middleware_redirect', 'two-factor.challenge'));
            }
        }

        return $next($request);
    }
}
