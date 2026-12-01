<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The connector link holds a secret token. Only an admin whose current
 * token matches gets in; anything else looks like a page that doesn't exist.
 */
class AuthenticateClaudeConnector
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) $request->route('token');

        $user = strlen($token) >= 40
            ? User::where('mcp_token_hash', hash('sha256', $token))->where('role', 'admin')->first()
            : null;

        abort_unless($user, 404);

        Auth::setUser($user);
        $request->route()->forgetParameter('token');

        return $next($request);
    }
}
