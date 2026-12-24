<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Role-based access control. Usage in routes: ->middleware('module:properties')
 * Several modules may be given (any one grants access): module:bookings,accounts
 */
class CheckModule
{
    public function handle(Request $request, Closure $next, string ...$modules)
    {
        $user = $request->user();
        foreach ($modules as $module) {
            if ($user && $user->canAccess($module)) {
                return $next($request);
            }
        }

        abort(403, __('You do not have permission to access this section.'));
    }
}
