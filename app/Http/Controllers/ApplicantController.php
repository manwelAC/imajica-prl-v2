<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Module;
use App\Models\ModuleResult;
use setasign\Fpdi\Fpdi;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;


class ApplicantController extends Controller
{
    public function dashboard()
    {
        return view('applicant.applicant-dashboard');
    }

    public function takeTest()
    {
        $modules = Module::where('category', 'applicant')->get();
        $moduleResults = ModuleResult::with('module')
            ->where('user_id', Auth::id())
            ->get();

        return view('applicant.applicant-take-test', compact('modules', 'moduleResults'));
    }


    public function startModule(Module $module)
    {
        // Check if the quiz has already been taken
        $quizTaken = ModuleResult::where('user_id', auth()->id())
            ->where('module_id', $module->id)
            ->exists();

        return view('applicant.module-view', compact('module', 'quizTaken'));
    }

    public function showQuiz(Module $module)
    {
        // Check if the quiz has already been taken
        $existingResult = ModuleResult::where('user_id', auth()->id())
            ->where('module_id', $module->id)
            ->first();

        if ($existingResult) {
            return redirect()->route('applicant.start_module', ['module' => $module->id])
                ->with('error', 'You have already completed this quiz. You cannot retake it.');
        }

        // Decode the quiz JSON data
        $module->quiz = json_decode($module->quiz, true);
        
        return view('applicant.module-quiz', compact('module'));
    }

    public function retakeQuiz(Request $request, Module $module)
    {
        try {
            // Delete the existing result
            ModuleResult::where('user_id', auth()->id())
                ->where('module_id', $module->id)
                ->delete();

            return response()->json([
                'success' => true,
                'message' => 'Previous quiz result deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Quiz retake error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while processing your request'
            ], 500);
        }
    }

    public function submitQuiz(Request $request, Module $module)
    {
        try {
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

            // Validate that all questions have been answered
            $quiz = json_decode($module->quiz, true);
            $unansweredQuestions = [];
            
            foreach ($quiz as $index => $question) {
                if (!isset($answers[$index]) || trim($answers[$index]) === '') {
                    $unansweredQuestions[] = $index + 1;
                }
            }
            
            if (!empty($unansweredQuestions)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please answer all questions. Unanswered questions: ' . implode(', ', $unansweredQuestions)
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

            foreach ($quiz as $index => $question) {
                // Skip if answer is not provided
                if (!isset($answers[$index])) {
                    continue;
                }

                $userAnswer = strtolower(trim($answers[$index]));
                $correctAnswer = strtolower(trim($question['answer']));

                // For multiple choice, do exact match
                if ($question['type'] === 'multiple_choice') {
                    if ($userAnswer === $correctAnswer) {
                        $correctAnswers++;
                    }
                }
                // For text answers, we could implement more flexible matching if needed
                else {
                    if ($userAnswer === $correctAnswer) {
                        $correctAnswers++;
                    }
                }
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
                    'role_id' => $user->role_id ?? 8, // Default to applicant role if not set
                    'name' => $user->firstName . ' ' . $user->lastName, // Use full name from user record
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
            Log::error('Quiz submission error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'There was an error submitting your quiz: ' . $e->getMessage()
            ], 500);
        }
    }

    public function showRegistrationForm()
    {
        return view('auth.register-applicant');
    }

    public function register(Request $request)
    {
        $request->validate([
            'firstName' => 'required|string|max:255',
            'middleName' => 'nullable|string|max:255',
            'lastName' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Combine the name parts into a full name
        $fullName = trim(implode(' ', array_filter([
            $request->firstName,
            $request->middleName,
            $request->lastName
        ])));

        $user = DB::table('users')->insertGetId([
            'name' => $fullName,
            'firstName' => $request->firstName,
            'middleName' => $request->middleName,
            'lastName' => $request->lastName,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role_id' => 8, // Applicant Role
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return redirect()->route('login')
            ->with('success', 'Registration successful! Please login to continue.');
    }

    public function generateCertificate(Request $request)
    {
        try {
            // Validate request
            $request->validate([
                'fullName' => 'required|string|max:255'
            ]);

            // Check if user has completed all modules
            $totalModules = Module::where('category', 'applicant')->count();
            $completedModules = ModuleResult::where('user_id', Auth::id())->count();

            if ($completedModules < $totalModules) {
                return response()->json([
                    'success' => false,
                    'message' => 'You need to complete all modules before generating a certificate'
                ], 403);
            }

            // Initialize FPDI
            $pdf = new Fpdi();
            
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
            $pdf->SetTextColor(0, 0, 0); // Black color for name
            
            // Center the name
            $name = strtoupper($request->fullName); // Uppercase the name
            $nameWidth = $pdf->GetStringWidth($name);
            $pageWidth = $pdf->GetPageWidth();
            $x = ($pageWidth - $nameWidth) / 2;
            
            // Add name (centered, below "PROUDLY PRESENTED TO")
            $pdf->SetXY($x, 113); // Adjusted Y position for your template
            $pdf->Write(0, $name);
            
            // Add date
            $pdf->SetFont('Helvetica', '', 14);
            $pdf->SetTextColor(0, 0, 0);
            $date = now()->format('F d, Y');
            $dateWidth = $pdf->GetStringWidth($date);
            $pdf->SetXY(($pageWidth * 0.75) - ($dateWidth / 2), 166); // Right side alignment
            $pdf->Write(0, $date);

            // Generate unique filename
            $filename = 'certificate_' . Str::slug($request->fullName) . '_' . time() . '.pdf';
            
            // Ensure the certificates directory exists
            if (!Storage::disk('public')->exists('certificates')) {
                Storage::disk('public')->makeDirectory('certificates');
            }

            // Save to storage
            $savePath = storage_path('app/public/certificates/' . $filename);
            $pdf->Output($savePath, 'F');

            $downloadUrl = route('applicant.download.certificate', ['filename' => $filename]);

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
        if (!Storage::disk('public')->exists('certificates/' . $filename)) {
            abort(404, 'Certificate file not found');
        }
        
        $path = storage_path('app/public/certificates/' . $filename);

        // Extract the base name without timestamp and extension
        $name = preg_replace('/^certificate_(.+?)_\d+\.pdf$/', '$1', $filename);
        $displayName = ucwords(str_replace('-', ' ', $name)) . ' Certificate.pdf';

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
                'moduleTitleX' => 'nullable|numeric', // X position for module title
                'moduleTitleY' => 'nullable|numeric', // Y position for module title
                'dateX' => 'nullable|numeric',        // X position for date
                'dateY' => 'nullable|numeric'         // Y position for date
            ]);

            // Initialize FPDI
            $pdf = new Fpdi();
            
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
            $pdf->SetTextColor(0, 0, 0); // Black color for name
            
            // Center the name
            $name = strtoupper($request->fullName); // Uppercase the name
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
            
            // Use provided X,Y coordinates for module title if available, otherwise center horizontally at default Y
            $moduleTitleX = $request->has('moduleTitleX') 
                ? $request->moduleTitleX 
                : ($pageWidth - $titleWidth) / 1.43;
            $moduleTitleY = $request->has('moduleTitleY') 
                ? $request->moduleTitleY 
                : 125; // Default Y position
            
            $pdf->SetXY($moduleTitleX, $moduleTitleY);
            $pdf->Write(0, $moduleTitle);
            
            // Add date with configurable position
            $pdf->SetFont('Helvetica', '', 14);
            $dateText = $request->completionDate;
            $dateWidth = $pdf->GetStringWidth($dateText);
            
            // Use provided X,Y coordinates for date if available, otherwise center horizontally at default Y
            $dateX = $request->has('dateX') 
                ? $request->dateX 
                : ($pageWidth - $dateWidth) / 1.32;
            $dateY = $request->has('dateY') 
                ? $request->dateY 
                : 165; // Default Y position
            
            $pdf->SetXY($dateX, $dateY);
            $pdf->Write(0, $dateText);

            // Generate unique filename
            $filename = 'module_certificate_' . Str::slug($request->fullName) . '_' . 
                       Str::slug($request->moduleTitle) . '_' . time() . '.pdf';
            
            // Ensure the certificates directory exists
            if (!Storage::disk('public')->exists('certificates')) {
                Storage::disk('public')->makeDirectory('certificates');
            }

            // Save to storage
            $savePath = storage_path('app/public/certificates/' . $filename);
            $pdf->Output($savePath, 'F');

            $downloadUrl = route('applicant.download.module.certificate', ['filename' => $filename]);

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
        if (!Storage::disk('public')->exists('certificates/' . $filename)) {
            abort(404, 'Module certificate file not found');
        }
        
        $path = storage_path('app/public/certificates/' . $filename);

        // Extract the module name and user name from filename
        $name = preg_replace('/^module_certificate_(.+?)_\d+\.pdf$/', '$1', $filename);
        $displayName = ucwords(str_replace('-', ' ', $name)) . ' Module Certificate.pdf';

        return response()->download($path, $displayName, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $displayName . '"'
        ]);
    }
}
