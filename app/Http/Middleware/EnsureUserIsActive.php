<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * يمنع الحسابات الموقوفة أو التي لم تعتمدها الإدارة بعد.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            abort(403, 'حسابك قيد المراجعة من قبل الإدارة');
        }

        return $next($request);
    }
}
