<?php

namespace App\Http\Middleware;

use App\Support\Registration;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes Fortify's /register (GET and POST) once any user exists.
 */
class EnsureRegistrationOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('register', 'register.store') && ! Registration::isOpen()) {
            return redirect()->route('login')
                ->with('status', __('التسجيل مغلق. اطلب من مدير النظام إنشاء حساب لك.'));
        }

        return $next($request);
    }
}
