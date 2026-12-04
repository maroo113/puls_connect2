<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cookie;

class SetLocaleController extends Controller
{
    public function __invoke(string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, ['ar', 'en'], true), 404);

        session(['locale' => $locale]);
        Cookie::queue('locale', $locale, 60 * 24 * 365);

        return redirect()->back();
    }
}
