<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class PreferenceController extends Controller
{
    public function setLocale($locale)
    {
        if (in_array($locale, ['en', 'ar'])) {
            Session::put('locale', $locale);
            
            if (auth()->check()) {
                auth()->user()->update(['locale' => $locale]);
            }
        }
        
        return back();
    }

    public function setTheme($theme)
    {
        if (in_array($theme, ['light', 'dark'])) {
            Session::put('theme', $theme);
            
            if (auth()->check()) {
                auth()->user()->update(['theme' => $theme]);
            }
        }
        
        return back();
    }
}
