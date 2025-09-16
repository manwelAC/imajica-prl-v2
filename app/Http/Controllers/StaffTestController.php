<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\Module;
use App\Models\ModuleResult;
use App\Models\CompileModule;

class StaffTestController extends Controller
{
    public function dashboard()
    {
        return view('staff-modules.staff-dashboard');
    }

    public function takeTest()
    {
        $modules = Module::where('category', 'staff')->get();
        $moduleResults = ModuleResult::where('user_id', Auth::id())->get();
        return view('staff-modules.staff-take-test', compact('modules', 'moduleResults'));
    }

    public function startModule(Module $module)
    {
        // Check if this module belongs to the staff category
        if ($module->category !== 'staff') {
            abort(403, 'This module is not available for staff.');
        }

        // Check if the quiz has already been taken
        $quizTaken = ModuleResult::where('user_id', Auth::id())
            ->where('module_id', $module->id)
            ->exists();

        return view('staff-modules.staff-module-view', compact('module', 'quizTaken'));
    }

    public function showQuiz(Module $module)
    {
        // Check if module belongs to staff category
        if ($module->category !== 'staff') {
            abort(403, 'This module is not available for staff.');
        }

        // Check if the quiz has already been taken
        $quizTaken = ModuleResult::where('user_id', Auth::id())
            ->where('module_id', $module->id)
            ->exists();

        // Get the questions for this module
        $questions = json_decode($module->quiz, true);
        
        return view('staff-modules.staff-module-quiz', compact('module', 'questions', 'quizTaken'));
    }

    public function retakeQuiz(Request $request, Module $module)
    {
        try {
            // Check if module belongs to staff category
            if ($module->category !== 'staff') {
                return response()->json([
                    'success' => false,
                    'message' => 'This module is not available for staff.'
                ], 403);
            }

            // Delete only the specific quiz result
            ModuleResult::where('user_id', Auth::id())
                ->where('module_id', $module->id)
                ->delete();

            return response()->json([
                'success' => true,
                'message' => 'Previous quiz result deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Staff quiz retake error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while processing your request'
            ], 500);
        }
    }

    public function submitQuiz(Request $request, Module $module)
    {
        // Validate the request
        $request->validate([
            'answers' => 'required|array',
        ]);

        // Get submitted answers
        $submittedAnswers = $request->answers;
        
        // Get correct answers from module
        $questions = json_decode($module->quiz, true);
        $correctAnswers = array_column($questions, 'answer');

        // Calculate score
        $score = 0;
        foreach ($submittedAnswers as $index => $answer) {
            if (isset($correctAnswers[$index]) && $answer == $correctAnswers[$index]) {
                $score++;
            }
        }

        // Save results
        ModuleResult::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'module_id' => $module->id,
            ],
            [
                'correct_answers' => $score,
                'total_questions' => count($correctAnswers),
                'answers' => json_encode($submittedAnswers),
            ]
        );

        return redirect()->route('staff.test_results')
            ->with('success', 'Quiz completed! Your score: ' . $score . '/' . count($correctAnswers));
    }

    public function testResults()
    {
        $results = ModuleResult::where('user_id', Auth::id())
            ->with('module')
            ->get();

        return view('staff-modules.staff-test-results', compact('results'));
    }

    public function generateCertificate(Request $request)
    {
        try {
            // Validate request
            $request->validate([
                'fullName' => 'required|string|max:255'
            ]);

            // Check if user has completed all modules with passing scores
            $totalModules = Module::where('category', 'staff')->count();
            $results = ModuleResult::where('user_id', Auth::id())
                ->join('modules', 'modules.id', '=', 'module_results.module_id')
                ->where('modules.category', 'staff')
                ->get();

            $completedModules = $results->count();
            $allPassed = $results->every(function($result) {
                return ($result->correct_answers / $result->total_questions) * 100 >= 75;
            });

            if ($completedModules < $totalModules || !$allPassed) {
                return response()->json([
                    'success' => false,
                    'message' => 'You need to complete all modules with a passing score (80% or higher) before generating a certificate'
                ], 403);
            }

            // Initialize FPDI
            $pdf = new \setasign\Fpdi\Fpdi();
            
            // Set the source PDF (your template)
            $template = storage_path('app/public/Imajica-Certificate.pdf'); // Use the common certificate template
            $pdf->setSourceFile($template);
            
            // Import the first page of the template
            $tplIdx = $pdf->importPage(1);
            
            // Add a page
            $pdf->AddPage('L'); // Landscape orientation
            
            // Use the imported page as template
            $pdf->useTemplate($tplIdx);
            
            // Set font and color for name
            $pdf->SetFont('Helvetica', 'B', 28);
            $pdf->SetTextColor(0, 0, 0);
            
            // Center the name
            $name = strtoupper($request->fullName);
            $nameWidth = $pdf->GetStringWidth($name);
            $pageWidth = $pdf->GetPageWidth();
            $x = ($pageWidth - $nameWidth) / 2;
            
            // Add name (centered)
            $pdf->SetXY($x, 113);
            $pdf->Write(0, $name);
            
            // Add date
            $pdf->SetFont('Helvetica', '', 14);
            $pdf->SetTextColor(0, 0, 0);
            $date = now()->format('F d, Y');
            $dateWidth = $pdf->GetStringWidth($date);
            $pdf->SetXY(($pageWidth * 0.75) - ($dateWidth / 2), 166);
            $pdf->Write(0, $date);

            // Generate unique filename
            $filename = 'staff_certificate_' . \Illuminate\Support\Str::slug($request->fullName) . '_' . time() . '.pdf';
            
            // Ensure the certificates directory exists
            if (!Storage::disk('public')->exists('certificates/staff')) {
                Storage::disk('public')->makeDirectory('certificates/staff');
            }

            // Save to storage
            $savePath = storage_path('app/public/certificates/staff/' . $filename);
            $pdf->Output($savePath, 'F');

            $downloadUrl = route('staff.download.certificate', ['filename' => $filename]);

            return response()->json([
                'success' => true,
                'message' => 'Certificate generated successfully',
                'certificateUrl' => $downloadUrl,
                'filename' => $filename
            ]);

        } catch (\Exception $e) {
            Log::error('Certificate generation error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate certificate: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadCertificate($filename)
    {
        $path = storage_path('app/public/certificates/staff/' . $filename);
        
        if (!Storage::disk('public')->exists('certificates/staff/' . $filename)) {
            abort(404, 'Certificate file not found');
        }

        // Extract the base name without timestamp and extension
        $name = preg_replace('/^staff_certificate_(.+?)_\d+\.pdf$/', '$1', $filename);
        $displayName = ucwords(str_replace('-', ' ', $name)) . ' Staff Certificate.pdf';

        return response()->download($path, $displayName, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $displayName . '"'
        ]);
    }

    public function generateModuleCertificate(Request $request)
    {
        try {
            // Validate request
            $request->validate([
                'fullName' => 'required|string',
                'moduleTitle' => 'required|string',
                'moduleId' => 'required|integer',
                'completionDate' => 'required|string',
            ]);

            // Check if user has passed this specific module with at least 75%
            $moduleResult = ModuleResult::where('user_id', Auth::id())
                ->where('module_id', $request->moduleId)
                ->first();

            if (!$moduleResult) {
                return response()->json([
                    'success' => false,
                    'message' => 'No results found for this module.'
                ], 404);
            }

            $percentage = ($moduleResult->correct_answers / $moduleResult->total_questions) * 100;
            if ($percentage < 75) {
                return response()->json([
                    'success' => false,
                    'message' => 'You need to achieve at least 75% to generate a certificate for this module.'
                ], 403);
            }

            // Initialize FPDI
            $pdf = new \setasign\Fpdi\Fpdi();
            
            // Set the source PDF (your template)
            $template = storage_path('app/public/Imajica-Certificate.pdf');
            $pdf->setSourceFile($template);
            
            // Import the first page of the template
            $tplIdx = $pdf->importPage(1);
            
            // Add a page
            $pdf->AddPage('L'); // Landscape orientation
            
            // Use the imported page as template
            $pdf->useTemplate($tplIdx);
            
            // Set font and color for name
            $pdf->SetFont('Helvetica', 'B', 28);
            $pdf->SetTextColor(0, 0, 0);
            
            // Center the name
            $name = strtoupper($request->fullName);
            $nameWidth = $pdf->GetStringWidth($name);
            $pageWidth = $pdf->GetPageWidth();
            $x = ($pageWidth - $nameWidth) / 2;
            
            // Add name (centered)
            $pdf->SetXY($x, 113);
            $pdf->Write(0, $name);
            
            // Add Module Title
            $pdf->SetFont('Helvetica', 'B', 15);
            $moduleTitle = strtoupper($request->moduleTitle);
            $titleWidth = $pdf->GetStringWidth($moduleTitle);
            $moduleTitleX = ($pageWidth - $titleWidth) / 1.43;
            
            $pdf->SetXY($moduleTitleX, 125);
            $pdf->Write(0, $moduleTitle);
            
            // Add date
            $pdf->SetFont('Helvetica', '', 14);
            $dateText = $request->completionDate;
            $dateWidth = $pdf->GetStringWidth($dateText);
            $dateX = ($pageWidth - $dateWidth) / 1.32;
            
            $pdf->SetXY($dateX, 165);
            $pdf->Write(0, $dateText);

            // Generate unique filename
            $filename = 'staff_module_certificate_' . \Illuminate\Support\Str::slug($request->fullName) . '_' . 
                       \Illuminate\Support\Str::slug($request->moduleTitle) . '_' . time() . '.pdf';
            
            // Ensure the certificates directory exists
            if (!Storage::disk('public')->exists('certificates/staff')) {
                Storage::disk('public')->makeDirectory('certificates/staff');
            }

            // Save to storage
            $savePath = storage_path('app/public/certificates/staff/' . $filename);
            $pdf->Output($savePath, 'F');

            $downloadUrl = route('staff.download.module.certificate', ['filename' => $filename]);

            return response()->json([
                'success' => true,
                'message' => 'Module certificate generated successfully',
                'certificateUrl' => $downloadUrl,
                'filename' => $filename
            ]);

        } catch (\Exception $e) {
            Log::error('Module certificate generation error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate module certificate: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadModuleCertificate($filename)
    {
        if (!Storage::disk('public')->exists('certificates/staff/' . $filename)) {
            abort(404, 'Module certificate file not found');
        }
        
        $path = storage_path('app/public/certificates/staff/' . $filename);

        // Extract the module name and user name from filename
        $name = preg_replace('/^staff_module_certificate_(.+?)_\d+\.pdf$/', '$1', $filename);
        $displayName = ucwords(str_replace('-', ' ', $name)) . ' Module Certificate.pdf';

        return response()->download($path, $displayName, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $displayName . '"'
        ]);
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
                    'error' => 'Results have already been compiled. Cannot recompile.'
                ], 400);
            }

            // Get total required modules
            $totalModules = Module::where('category', 'staff')->count();

            // Get all module results
            $moduleResults = ModuleResult::where('user_id', $userId)->get();

            if ($moduleResults->isEmpty()) {
                return response()->json([
                    'error' => 'No module results found to compile.'
                ], 400);
            }

            if ($moduleResults->count() < $totalModules) {
                return response()->json([
                    'error' => 'Please complete all modules before compiling results.'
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
                'status' => $totalPercentage >= 75 ? 'PASSED' : 'FAILED',
                'total_questions' => $totalQuestions,
                'total_correct' => $totalCorrect,
                'percentage' => $totalPercentage
            ]);

            return response()->json([
                'success' => true,
                'percentage' => $totalPercentage,
                'status' => $compiledResult->status
            ]);

        } catch (\Exception $e) {
            Log::error('Error in compileModuleResults: ' . $e->getMessage());
            return response()->json([
                'error' => 'An error occurred while compiling the results.'
            ], 500);
        }
    }
}