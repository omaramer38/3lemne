<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function __invoke(): View
    {
        $plans = Plan::query()
            ->where('status', 'active')
            ->orderBy('price')
            ->get();

        return view('landing', compact('plans'));
    }
}
