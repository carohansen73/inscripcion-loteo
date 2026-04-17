<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;

class HomeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $scholarships = Scholarship::all();

        //$scholarships = Scholarship::where('active', true)->get();

        return view('student.home', compact('scholarships'));
    }


}
