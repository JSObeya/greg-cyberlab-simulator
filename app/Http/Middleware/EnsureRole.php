<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            auth()->logout();

            return redirect()->route('login')->with('error', 'Your account is not active.');
        }

        if ($roles !== [] && ! $user->hasRole(...$roles)) {
            abort(403, 'Unauthorized: insufficient role privileges for this operation.');
        }

        return $next($request);
    }
}
