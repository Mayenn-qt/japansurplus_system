<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        abort_unless($user?->role === $role, Response::HTTP_FORBIDDEN);

        if ($role === 'staff') {
            abort_unless($user->branch_id, Response::HTTP_FORBIDDEN, 'Your staff account must be assigned to a branch.');
            $request->session()->put('branch_id', (int) $user->branch_id);
        }

        return $next($request);
    }
}