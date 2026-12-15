<?php

namespace App\Http\Middleware;

use App\Enums\UserType;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountType
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $type): Response
    {
        $user = $request->user();
        $accountType = UserType::tryFrom($type);

        if (! $user instanceof User || ! $accountType instanceof UserType || $user->type !== $accountType) {
            throw new AuthorizationException('This account cannot access this app.');
        }

        return $next($request);
    }
}
