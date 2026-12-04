<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->hasSession() ? $request->session()->get('locale') : null;

        $locale ??= $request->cookie('locale');

        app()->setLocale(in_array($locale, ['ar', 'en'], true) ? $locale : config('app.locale'));

        return $next($request);
    }
}
