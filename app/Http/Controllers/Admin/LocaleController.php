<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale)
    {
        $request->user()->forceFill(['locale' => $locale])->save();

        return redirect()->back(fallback: '/admin');
    }
}
