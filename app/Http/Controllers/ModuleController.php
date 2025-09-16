<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\ModuleResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ModuleController extends Controller
{
    public function index()
    {
        $modules = Module::latest()->get();
        return view('applicant_manager.create-module', compact('modules'));
    }

    public function create()
    {
        $modules = Module::latest()->get();
        return view('applicant_manager.create-module', compact('modules'));
    }

    public function store(Request $request)
    {
    ini_set('upload_max_filesize', '11000M');
    ini_set('post_max_size', '11000M');
    ini_set('memory_limit', '12000M');
    // allow long running ffmpeg operations during upload processing
    set_time_limit(0);
    ini_set('max_input_time', '0');

        $request->validate([
            'category' => 'required|string|in:applicant,staff,manager',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'youtube_embeds' => 'required|array|min:1',
            'youtube_embeds.*' => 'required|string',
            'video_titles' => 'required|array|min:1',
            'video_titles.*' => 'required|string',
            'thumbnail' => 'required|image',
            'questions' => 'required|array|min:1',
        ]);

        try {
            // Handle thumbnail upload
            $thumbnailPath = $request->file('thumbnail')->store('thumbnails', 'public');

            // Store YouTube embed codes as JSON
            $youtubeEmbeds = $request->youtube_embeds;
            
            // Create module record
            $module = Module::create([
                'category' => $request->category,
                'title' => $request->title,
                'description' => $request->description,
                'video_path' => json_encode($youtubeEmbeds),
                'video_titles' => json_encode($request->video_titles),
                'thumb_path' => $thumbnailPath,
                'quiz' => json_encode($request->questions),
            ]);

            return response()->json([
                'success' => true,
                'id' => $module->id,
                'title' => $module->title,
                'description' => $module->description,
                'thumbnail_url' => Storage::url($module->thumb_path),
                'video_path' => $module->video_path,
                'video_titles' => $module->video_titles,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating module: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        $module = Module::findOrFail($id);
        return view('applicant_manager.modules.show', compact('module'));
    }

    public function quiz($id)
    {
        $module = Module::findOrFail($id);
        $quiz = json_decode($module->quiz, true);
        return view('applicant_manager.modules.quiz', compact('module', 'quiz'));
    }

    public function destroy(Module $module)
    {
        Log::info('Attempting to delete module:', ['id' => $module->id]);
        try {
            DB::beginTransaction();

            // Delete all quiz results for this module
            ModuleResult::where('module_id', $module->id)->delete();

            // Delete the thumbnail if it exists
            if ($module->thumb_path) {
                Storage::delete('public/' . $module->thumb_path);
            }

            // Delete the module
            $module->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Module deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete module: ' . $e->getMessage()
            ], 500);
        }
    }
}
