<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The deploy page only exists while DEPLOY_KEY is set, and only for a
 * session that has entered that key.
 */
class RequireDeployKey
{
    public function handle(Request $request, Closure $next)
    {
        abort_if(blank(config('agent.deploy_key')), 404);

        if (! $request->session()->get('deploy_unlocked') && ! $request->routeIs('deploy.unlock', 'deploy.login')) {
            return redirect()->route('deploy.login');
        }

        return $next($request);
    }
}
