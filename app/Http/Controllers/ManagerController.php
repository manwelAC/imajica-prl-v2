<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\ModuleResult;
use App\Models\CompileModule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ManagerController extends Controller
{
    public function dashboard()
    {
        return view('manager-modules.manager-dashboard');
    }

    public function index()
    {
        $modules = Module::where('category', 'manager')->get();
        $moduleResults = ModuleResult::where('user_id', Auth::id())
            ->join('modules', 'module_results.module_id', '=', 'modules.id')
            ->select('module_results.*', 'modules.title')
            ->get();

        return view('manager-modules.manager-take-test', compact('modules', 'moduleResults'));
    }

    public function takeTest()
    {
        $modules = Module::where('category', 'manager')->get();
        $moduleResults = ModuleResult::where('user_id', Auth::id())
            ->join('modules', 'module_results.module_id', '=', 'modules.id')
            ->select('module_results.*', 'modules.title')
            ->get();

        return view('manager-modules.manager-take-test', compact('modules', 'moduleResults'));
    }

    public function testResults()
    {
        $results = ModuleResult::with('module')
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('manager-modules.manager-test-results', compact('results'));
    }

    public function startModule(Module $module)
    {
        // Verify if the module is for managers
        if ($module->category !== 'manager') {
            return redirect()->route('manager.take_test')
                ->with('error', 'Access denied. This module is not for managers.');
        }

        // Decode video titles and paths if they exist
        if ($module->video_titles) {
            $module->video_titles = json_decode($module->video_titles, true);
        }

        // Decode and sanitize video paths
        if ($module->video_path) {
            $embedCodes = is_array($module->video_path) 
                ? $module->video_path 
                : json_decode($module->video_path, true);

            if (is_array($embedCodes)) {
                $module->video_path = array_map(function($code) {
                    // Remove any file:// protocol
                    $code = preg_replace('/file:\/\/[^"\']+/', '', $code);
                    // Ensure proper YouTube embed URL
                    $code = str_replace('youtube.com/embed/', 'youtube.com/embed/', $code);
                    // Add missing allow attributes for YouTube
                    if (strpos($code, 'youtube.com/embed/') !== false && strpos($code, 'allow=') === false) {
                        $code = str_replace('></iframe>', ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>', $code);
                    }
                    return $code;
                }, $embedCodes);
            }
        }

        // Check if the quiz has already been taken
        $quizResult = ModuleResult::where('user_id', auth()->id())
            ->where('module_id', $module->id)
            ->first();
            
        $quizTaken = $quizResult !== null;

        return view('manager-modules.manager-module-view', compact('module', 'quizTaken', 'quizResult'));
    }

    public function showQuiz(Module $module)
    {
        // Verify if the module is for managers
        if ($module->category !== 'manager') {
            return redirect()->route('manager.take_test')
                ->with('error', 'Access denied. This module is not for managers.');
        }

        // Check if the quiz has already been taken
        $existingResult = ModuleResult::where('user_id', auth()->id())
            ->where('module_id', $module->id)
            ->first();

        if ($existingResult) {
            return redirect()->route('manager.start_module', ['module' => $module->id])
                ->with('error', 'You have already completed this quiz. You cannot retake it.');
        }

        // Decode the quiz JSON data
        $module->quiz = json_decode($module->quiz, true);
        
        return view('manager-modules.manager-module-quiz', compact('module'));
    }

    public function retakeQuiz(Request $request, Module $module)
    {
        try {
            // Verify if the module is for managers
            if ($module->category !== 'manager') {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. This module is not for managers.'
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
            Log::error('Manager quiz retake error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while processing your request'
            ], 500);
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

            // Get total required modules
            $totalModules = Module::where('category', 'manager')->count();

            // Get all module results
            $moduleResults = ModuleResult::where('user_id', $userId)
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
                'status' => $totalPercentage >= 75 ? 'PASSED' : 'FAILED',
            ]);

            return response()->json([
                'success' => true,
                'total_questions' => $totalQuestions,
                'total_correct_answers' => $totalCorrect,
                'percentage' => $totalPercentage,
            ]);

        } catch (\Exception $e) {
            Log::error('Error in compileModuleResults: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while compiling the results.'
            ], 500);
        }
    }

    public function submitQuiz(Request $request, Module $module)
    {
        try {
            // Verify if the module is for managers
            if ($module->category !== 'manager') {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. This module is not for managers.'
                ], 403);
            }

            // Check if quiz has already been taken
            $existingResult = ModuleResult::where('user_id', auth()->id())
                ->where('module_id', $module->id)
                ->first();

            if ($existingResult) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have already completed this quiz. You cannot retake it.'
                ], 400);
            }

            $answers = $request->input('answers');
            if (!$answers) {
                return response()->json([
                    'success' => false,
                    'message' => 'No answers provided'
                ], 400);
            }

            $quiz = json_decode($module->quiz, true);
            if (!$quiz) {
                return response()->json([
                    'success' => false,
                    'message' => 'Quiz data is invalid'
                ], 400);
            }
            
            $correctAnswers = 0;
            $totalQuestions = count($quiz);
            $unansweredQuestions = [];

            foreach ($quiz as $index => $question) {
                // Check if question is answered
                if (!isset($answers[$index]) || trim($answers[$index]) === '') {
                    $unansweredQuestions[] = $index + 1;
                    continue;
                }

                $userAnswer = strtolower(trim($answers[$index]));
                $correctAnswer = strtolower(trim($question['answer']));

                // Handle different question types
                if ($question['type'] === 'multiple_choice') {
                    // Exact match for multiple choice
                    if ($userAnswer === $correctAnswer) {
                        $correctAnswers++;
                    }
                } else {
                    // More flexible matching for text answers
                    // Remove extra spaces and do case-insensitive comparison
                    $userAnswer = preg_replace('/\s+/', ' ', $userAnswer);
                    $correctAnswer = preg_replace('/\s+/', ' ', $correctAnswer);
                    if ($userAnswer === $correctAnswer) {
                        $correctAnswers++;
                    }
                }
            }

            // If there are unanswered questions, return error
            if (!empty($unansweredQuestions)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please answer all questions. Unanswered questions: ' . implode(', ', $unansweredQuestions)
                ], 400);
            }

            $user = Auth::user();
            
            Log::info('User data:', [
                'id' => $user->id ?? null,
                'firstName' => $user->firstName ?? null,
                'lastName' => $user->lastName ?? null,
                'role_id' => $user->role_id ?? null
            ]);
            
            if (!$user || !$user->firstName || !$user->lastName) {
                return response()->json([
                    'success' => false,
                    'message' => 'User information is incomplete'
                ], 400);
            }

            // Create or update module result
            $result = ModuleResult::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'module_id' => $module->id,
                ],
                [
                    'title' => $module->title,
                    'role_id' => $user->role_id,
                    'name' => $user->firstName . ' ' . $user->lastName,
                    'correct_answers' => $correctAnswers,
                    'total_questions' => $totalQuestions,
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Quiz submitted successfully',
                'score' => [
                    'correct' => $correctAnswers,
                    'total' => $totalQuestions,
                    'percentage' => ($correctAnswers / $totalQuestions) * 100
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'There was an error submitting your quiz: ' . $e->getMessage()
            ], 500);
        }
    }

    public function generateCertificate(Request $request)
    {
        try {
            // Validate request
            $request->validate([
                'fullName' => 'required|string|max:255'
            ]);

            // Check if user has completed all modules with passing scores
            $totalModules = Module::where('category', 'manager')->count();
            $results = ModuleResult::where('user_id', Auth::id())
                ->join('modules', 'modules.id', '=', 'module_results.module_id')
                ->where('modules.category', 'manager')
                ->get();

            $completedModules = $results->count();
            $allPassed = $results->every(function($result) {
                return ($result->correct_answers / $result->total_questions) * 100 >= 75;
            });

            if ($completedModules < $totalModules || !$allPassed) {
                return response()->json([
                    'success' => false,
                    'message' => 'You need to complete all modules with a passing score (75% or higher) before generating a certificate'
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
            $pdf->SetTextColor(0, 0, 0); // Black color for name
            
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
            $filename = 'manager_certificate_' . \Illuminate\Support\Str::slug($request->fullName) . '_' . time() . '.pdf';
            
            // Ensure the certificates directory exists
            if (!Storage::disk('public')->exists('certificates/manager')) {
                Storage::disk('public')->makeDirectory('certificates/manager');
            }

            // Save to storage
            $savePath = storage_path('app/public/certificates/manager/' . $filename);
            $pdf->Output($savePath, 'F');

            $downloadUrl = route('manager.download.certificate', ['filename' => $filename]);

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
        $path = storage_path('app/public/certificates/manager/' . $filename);
        
        if (!Storage::disk('public')->exists('certificates/manager/' . $filename)) {
            abort(404, 'Certificate file not found');
        }

        // Extract the base name without timestamp and extension
        $name = preg_replace('/^manager_certificate_(.+?)_\d+\.pdf$/', '$1', $filename);
        $displayName = ucwords(str_replace('-', ' ', $name)) . ' Manager Certificate.pdf';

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
                'completionDate' => 'required|string',
                'moduleTitleX' => 'nullable|numeric',
                'moduleTitleY' => 'nullable|numeric',
                'dateX' => 'nullable|numeric',
                'dateY' => 'nullable|numeric'
            ]);

            // Verify passing grade
            $moduleResult = ModuleResult::where('user_id', Auth::id())
                ->whereHas('module', function($query) use ($request) {
                    $query->where('title', $request->moduleTitle)
                          ->where('category', 'manager');
                })
                ->first();

            if (!$moduleResult || ($moduleResult->correct_answers / $moduleResult->total_questions * 100) < 75) {
                return response()->json([
                    'success' => false,
                    'message' => 'You need a passing grade of 75% or higher to generate a certificate for this module.'
                ], 403);
            }

            // Initialize FPDI
            $pdf = new \setasign\Fpdi\Fpdi();
            
            // Set the source PDF (your template)
            $template = storage_path('app/public/Imajica-certificate-manager.pdf');
            $pdf->setSourceFile($template);
            
            // Import the first page of the template
            $tplIdx = $pdf->importPage(1);
            
            // Add a page
            $pdf->AddPage('L'); // Landscape orientation
            
            // Use the imported page as template
            $pdf->useTemplate($tplIdx);
            
            // Set font and color for name
            $pdf->SetFont('Helvetica', 'B', 28);
            $pdf->SetTextColor(0, 0, 0); // Black color for name
            
            // Center the name
            $name = strtoupper($request->fullName);
            $nameWidth = $pdf->GetStringWidth($name);
            $pageWidth = $pdf->GetPageWidth();
            $x = ($pageWidth - $nameWidth) / 2;
            
            // Add name (centered)
            $pdf->SetXY($x, 113);
            $pdf->Write(0, $name);
            
            // Add Module Title with configurable position
            $pdf->SetFont('Helvetica', 'B', 15);
            $moduleTitle = strtoupper($request->moduleTitle);
            $titleWidth = $pdf->GetStringWidth($moduleTitle);
            
            $moduleTitleX = $request->has('moduleTitleX') 
                ? $request->moduleTitleX 
                : ($pageWidth - $titleWidth) / 2;
            $moduleTitleY = $request->has('moduleTitleY') 
                ? $request->moduleTitleY 
                : 132;
            
            $pdf->SetXY($moduleTitleX, $moduleTitleY);
            $pdf->Write(0, $moduleTitle);
            
            // Add date with configurable position
            $pdf->SetFont('Helvetica', '', 14);
            $dateText = $request->completionDate;
            $dateWidth = $pdf->GetStringWidth($dateText);
            
            $dateX = $request->has('dateX') 
                ? $request->dateX 
                : ($pageWidth - $dateWidth) / 1.32;
            $dateY = $request->has('dateY') 
                ? $request->dateY 
                : 165;
            
            $pdf->SetXY($dateX, $dateY);
            $pdf->Write(0, $dateText);

            // Generate unique filename
            $filename = 'manager_module_certificate_' . \Illuminate\Support\Str::slug($request->fullName) . '_' . 
                       \Illuminate\Support\Str::slug($request->moduleTitle) . '_' . time() . '.pdf';
            
            // Ensure the certificates directory exists
            if (!Storage::disk('public')->exists('certificates/manager/modules')) {
                Storage::disk('public')->makeDirectory('certificates/manager/modules');
            }

            // Save to storage
            $savePath = storage_path('app/public/certificates/manager/modules/' . $filename);
            $pdf->Output($savePath, 'F');

            $downloadUrl = route('manager.download.module.certificate', ['filename' => $filename]);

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
        if (!Storage::disk('public')->exists('certificates/manager/modules/' . $filename)) {
            abort(404, 'Module certificate file not found');
        }
        
        $path = storage_path('app/public/certificates/manager/modules/' . $filename);

        // Extract the module name and user name from filename
        preg_match('/manager_module_certificate_(.+?)_(.+?)_\d+\.pdf$/', $filename, $matches);
        if (count($matches) >= 3) {
            $name = $matches[1];
            $module = $matches[2];
            $displayName = ucwords(str_replace('-', ' ', $name)) . ' - ' . 
                          ucwords(str_replace('-', ' ', $module)) . ' Certificate.pdf';
        } else {
            $displayName = $filename;
        }

        return response()->download($path, $displayName, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $displayName . '"'
        ]);
    }
}