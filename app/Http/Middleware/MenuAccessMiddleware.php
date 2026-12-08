<?php

namespace App\Http\Middleware;

use App\Support\Menu;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MenuAccessMiddleware
{
    /**
     * Agar route kisi user-wise menu ka hai aur user ko wo menu allowed nahi — 403.
     * (Sirf sidebar chhupana kaafi nahi, seedha URL type karne par bhi rokna hai.)
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $key  = Menu::keyForRoute($request->route()?->getName());

        if ($user && $key && ! $user->canSeeMenu($key)) {
            abort(403, 'Aapke paas is menu ka access nahi hai.');
        }

        return $next($request);
    }
}
