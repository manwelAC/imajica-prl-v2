<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ModuleResult;
use Illuminate\Support\Facades\Auth;

class ApplicantTestController extends Controller
{
    public function showResults()
    {
        $results = ModuleResult::with('module')
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();
            
        $isCompiled = \App\Models\CompileModule::where('user_id', Auth::id())
            ->where('role_id', 8) // Applicant role
            ->exists();

        return view('applicant.applicant-test-results', compact('results', 'isCompiled'));
    }
}
