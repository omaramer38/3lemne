<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemIncidentReport;
use Illuminate\Http\Request;

class IncidentController extends Controller
{
    public function index()
    {
        // Load incidents, newest first
        $incidents = SystemIncidentReport::orderBy('created_at', 'desc')->paginate(20);
        return view('admin.system-incidents.index', compact('incidents'));
    }
}
