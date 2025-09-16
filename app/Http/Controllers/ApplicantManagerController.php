<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\DataTables;
use App\Models\CompileModule;
use App\Models\Module;
use App\Models\User;
use Carbon\Carbon;


class ApplicantManagerController extends Controller
{
    public function dashboard()
    {
        return redirect()->route('announcement');
    }

    public function getTestResults(Request $request)
    {
        try {
            // Get only the compiled results
            $query = DB::table('compiled_module_results')
                ->join('users', 'users.id', '=', 'compiled_module_results.user_id')
                ->select([
                    'users.name',
                    DB::raw("'Combined Modules' as module_name"), // Show as combined result
                    'compiled_module_results.id',
                    'compiled_module_results.user_id',
                    'compiled_module_results.total_questions',
                    'compiled_module_results.total_correct_answers',
                    'compiled_module_results.total_percentage',
                    'compiled_module_results.status',
                    'compiled_module_results.hiring_status',
                    'compiled_module_results.created_at'
                ]);

            // Debug log the query
            Log::info('Test results query', [
                'sql' => $query->toSql(),
                'bindings' => $query->getBindings()
            ]);

            return DataTables::of($query)->toJson();
        } catch (\Exception $e) {
            Log::error('Error in getTestResults: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch test results'], 500);
        }
    }

    public function applicants()
    {
        return view('applicant_manager.a-manager-applicants');
    }

    public function applicantsList(Request $request)
    {
        try {
            $applicants = DB::table('users')
                ->select([
                    'users.id',
                    'users.role_id',
                    'users.name',
                    'users.email',
                    'users.created_at as date_applied'
                ])
                ->where('role_id', 8) // Using role_id 8 for Applicants
                ->orderBy('users.created_at', 'desc');

            return DataTables::of($applicants)
                ->addColumn('actions', function ($row) {
                    $actions = '<div class="btn-group">';
                    $actions .= '<button type="button" class="btn btn-danger btn-sm delete-applicant" data-id="'.$row->id.'"><i class="fas fa-trash"></i></button>';
                    $actions .= '</div>';
                    return $actions;
                })
                ->editColumn('date_applied', function ($row) {
                    return date('M d, Y', strtotime($row->date_applied));
                })
                ->rawColumns(['actions'])
                ->make(true);
        } catch (\Exception $e) {
            Log::error('Error in applicantsList: ' . $e->getMessage());
            return response()->json(['error' => 'An error occurred while fetching applicants.'], 500);
        }
    }

    public function testResults()
    {
        return view('applicant_manager.test-results');
    }

    public function updateHiringStatus(Request $request)
    {
        try {
            DB::beginTransaction();

            // Update hiring status in compiled results
            $result = CompileModule::findOrFail($request->id);
            $result->hiring_status = $request->status;
            $result->save();

            // If the applicant is hired, update their role to Staff
            if ($request->status === 'Hired') {
                $user = DB::table('users')
                    ->where('id', $result->user_id)
                    ->update(['role_id' => 2]); // 2 is the Staff role
            }

            DB::commit();
            return response()->json([
                'success' => true, 
                'message' => $request->status === 'Hired' 
                    ? 'Applicant has been hired and role updated to Staff' 
                    : 'Status updated successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in updateHiringStatus: ' . $e->getMessage());
            return response()->json(['error' => 'An error occurred while updating status.'], 500);
        }
    }

public function compileModuleResults(Request $request)
{
    try {
        $userId = $request->user_id;
        $roleId = $request->role_id;

        // Check if compilation already exists
        $existingCompilation = CompileModule::where('user_id', $userId)
            ->where('role_id', $roleId)
            ->first();

        if ($existingCompilation) {
            return response()->json([
                'success' => false,
                'error' => 'Results have already been compiled. Cannot recompile.'
            ], 400);
        }

        // Get total required modules and completed modules
        $totalModules = Module::where('category', 'applicant')->count();
        $moduleResults = DB::table('module_results')
            ->where('user_id', $userId)
            ->where('role_id', $roleId)
            ->get();

        if ($moduleResults->isEmpty()) {
            return response()->json(['error' => 'No test results found for this user.'], 404);
        }

        if ($moduleResults->count() < $totalModules) {
            return response()->json([
                'error' => 'All modules must be completed before compilation.',
                'completed' => $moduleResults->count(),
                'total' => $totalModules
            ], 400);
        }

        // Calculate totals from all modules
        $totalQuestions = $moduleResults->sum('total_questions');
        $totalCorrect = $moduleResults->sum('correct_answers');
        $totalPercentage = ($totalCorrect / $totalQuestions) * 100;
        
        // Create compiled result
        $compiledResult = CompileModule::create([
            'user_id' => $userId,
            'role_id' => $roleId,
            'total_questions' => $totalQuestions,
            'total_correct_answers' => $totalCorrect,
            'total_percentage' => $totalPercentage,
            'status' => $totalPercentage >= 75 ? 'Passed' : 'Failed', // Set status based on overall percentage
            'hiring_status' => 'Pending'
        ]);

        return response()->json([
            'success' => true, 
            'message' => 'Module results compiled successfully',
            'data' => $compiledResult,
            'total_questions' => $totalQuestions,
            'total_correct_answers' => $totalCorrect,
            'percentage' => $totalPercentage
        ]);
    } catch (\Exception $e) {
        Log::error('Error in compileModuleResults: ' . $e->getMessage());
        Log::error('Exception trace: ' . $e->getTraceAsString());
        
        return response()->json([
            'error' => 'An error occurred while compiling results.',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}

    public function viewApplicant($id)
    {
        $applicant = DB::table('users')
            ->where('id', $id)
            ->where('role_id', 8)
            ->first();
            
        if (!$applicant) {
            return response()->json(['error' => 'Applicant not found'], 404);
        }

        return response()->json($applicant);
    }

    public function updateApplicant(Request $request, $id)
    {
        $applicant = DB::table('users')
            ->where('id', $id)
            ->where('role_id', 8)
            ->update([
                'name' => $request->name,
                'email' => $request->email,
                'status' => $request->status,
                'position_applied' => $request->position_applied
            ]);

        return response()->json(['success' => true]);
    }

    public function deleteApplicant($id)
    {
        DB::table('users')
            ->where('id', $id)
            ->where('role_id', 8)
            ->delete();

        return response()->json(['success' => true]);
    }

    public function module()
    {
        $modules = \App\Models\Module::latest()->get();
        return view('applicant_manager.create-module', compact('modules'));
    }

    public function getApplicantTestResults()
    {
        $results = DB::table('module_results')
            ->join('users', 'module_results.user_id', '=', 'users.id')
            ->join('modules', 'module_results.module_id', '=', 'modules.id')
            ->where('users.role_id', 8) // Applicant role
            ->select([
                'users.name',
                'modules.title as module_title',
                DB::raw('CONCAT(module_results.correct_answers, "/", module_results.total_questions) as score'),
                'module_results.created_at as date_taken',
                DB::raw('(module_results.correct_answers / module_results.total_questions * 100) as status')
            ]);

        return DataTables::of($results)->make(true);
    }

    public function getStaffTestResults()
    {
        $results = DB::table('module_results')
            ->join('users', 'module_results.user_id', '=', 'users.id')
            ->join('modules', 'module_results.module_id', '=', 'modules.id')
            ->where('users.role_id', 2) // Staff role
            ->select([
                'users.name',
                'modules.title as module_title',
                DB::raw('CONCAT(module_results.correct_answers, "/", module_results.total_questions) as score'),
                'module_results.created_at as date_taken',
                DB::raw('(module_results.correct_answers / module_results.total_questions * 100) as status')
            ]);

        return DataTables::of($results)->make(true);
    }

    public function getManagerTestResults()
    {
        // Debug: Log query parameters
        Log::info('Running manager test results query');
        
        $results = DB::table('module_results')
            ->join('users', 'module_results.user_id', '=', 'users.id')
            ->join('modules', 'module_results.module_id', '=', 'modules.id')
            ->where('users.role_id', 10) // Manager role
            ->where('modules.category', 'manager') // Match the exact category from your database
            ->select([
                'users.name',
                'modules.title as module_title',
                DB::raw('CONCAT(module_results.correct_answers, "/", module_results.total_questions) as score'),
                'module_results.created_at as date_taken',
                DB::raw('(module_results.correct_answers / module_results.total_questions * 100) as status')
            ]);
            
        // Debug log the query
        Log::info('Manager test results query', [
            'sql' => $results->toSql(),
            'bindings' => $results->getBindings()
        ]);

        return DataTables::of($results)->make(true);
    }

    /**
     * Get detailed module results for an applicant
     */
    public function getModuleDetails(Request $request)
    {
        try {
            // Get the compiled result first to get the user_id
            $compiledResult = DB::table('compiled_module_results')
                ->where('id', $request->id)
                ->first();

            if (!$compiledResult) {
                return response()->json(['error' => 'Compiled result not found'], 404);
            }

            // Get all module results for this user
            $results = DB::table('module_results')
                ->join('modules', 'modules.id', '=', 'module_results.module_id')
                ->where('module_results.user_id', $compiledResult->user_id)
                ->select([
                    'modules.title as module_name',
                    'module_results.total_questions',
                    'module_results.correct_answers',
                    DB::raw('ROUND(CAST(module_results.correct_answers AS FLOAT) / NULLIF(module_results.total_questions, 0) * 100, 2) as percentage'),
                    'module_results.created_at as date_taken'
                ])
                ->orderBy('module_results.created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $results
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getModuleDetails: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch module details'], 500);
        }
    }
}