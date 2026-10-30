<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $scholarships = Scholarship::where('is_active', true)->orderBy('sort')->get();

        return view('student.home', compact('scholarships'));
    }
}
