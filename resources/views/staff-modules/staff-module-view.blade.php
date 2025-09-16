@extends('layouts.front-app')

@section('title')
    {{ $module->title }}
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-titles">{{ $module->title }}</h2>
                        <a href="{{ route('staff.take_test') }}" class="btn btn-primary">Back to Modules</a>
                    </div>
                    <div class="card-body">
                        <div class="module-content">
                            <div class="row g-0">
                                <!-- Sidebar -->
                                <div class="col-md-3 border-end">
                                    <div class="video-list p-3">
                                        <!-- Module Title -->
                                        <div class="module-sidebar-title mb-4">
                                            <h5>{{ $module->title }}</h5>
                                        </div>

                                        @php
                                            // Handle both pre-decoded and string JSON
                                            $embedCodes = is_array($module->video_path) 
                                                ? $module->video_path 
                                                : json_decode($module->video_path, true);
                                            
                                            $videoTitles = is_array($module->video_titles)
                                                ? $module->video_titles
                                                : json_decode($module->video_titles, true);
                                            
                                            if (!is_array($videoTitles)) {
                                                $videoTitles = array_map(function($index) {
                                                    return "Video " . ($index + 1);
                                                }, array_keys($embedCodes ?? []));
                                            }
                                        @endphp
                                        
                                        @if(is_array($embedCodes) && count($embedCodes) > 0)
                                            @foreach($embedCodes as $index => $embedCode)
                                                <div class="video-title mb-2">
                                                    <a href="#" 
                                                       class="d-block p-2 text-decoration-none video-link @if($index === 0) active @endif"
                                                       data-video-index="{{ $index }}">
                                                        <i class="far fa-play-circle me-2"></i>
                                                        {{ $videoTitles[$index] ?? 'Video ' . ($index + 1) }}
                                                    </a>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>

                                <!-- Main Content -->
                                <div class="col-md-9">
                                    <div class="content-area p-4">
                                        <!-- Video Section -->
                                        <div class="video-container mb-4">
                                            @php
                                                if (is_array($embedCodes)) {
                                                    $embedCodes = array_map(function($code) {
                                                        return is_string($code) ? stripslashes($code) : $code;
                                                    }, $embedCodes);
                                                }
                                            @endphp
                                            
                                            @if(is_array($embedCodes) && count($embedCodes) > 0)
                                                @foreach($embedCodes as $index => $embedCode)
                                                    <div class="embed-responsive video-frame mb-3 @if($index !== 0) d-none @endif"
                                                         data-video-index="{{ $index }}">
                                                        {!! $embedCode !!}
                                                    </div>
                                                @endforeach
                                            @else
                                                <div class="embed-responsive">
                                                    {!! $module->video_path !!}
                                                </div>
                                            @endif

                                            <!-- Description -->
                                            <div class="module-description mb-4">
                                                <h4>Description</h4>
                                                <p>{{ $module->description }}</p>
                                            </div>
                                        </div>

                                        <!-- Quiz Status and Buttons -->
                                        <div class="text-center mt-4">
                                            @if(isset($quizTaken) && $quizTaken)
                                                @php
                                                    $moduleResult = \App\Models\ModuleResult::where('user_id', auth()->id())
                                                        ->where('module_id', $module->id)
                                                        ->first();
                                                    
                                                    $percentage = $moduleResult ? ($moduleResult->correct_answers / $moduleResult->total_questions) * 100 : 0;
                                                    $hasPassed = $percentage >= 75;
                                                @endphp

                                                <div class="alert alert-{{ $hasPassed ? 'success' : 'info' }} mb-3">
                                                    @if($hasPassed)
                                                        Congratulations! You have passed this module with {{ number_format($percentage, 1) }}%.
                                                    @else
                                                        You have completed this quiz with {{ number_format($percentage, 1) }}%. A minimum of 75% is required to pass.
                                                    @endif
                                                </div>

                                                <div class="btn-group">
                                                    <a href="{{ route('staff.test_results') }}" class="btn btn-primary btn-lg">
                                                        View Test Results
                                                    </a>
                                                    <button type="button" class="btn btn-warning btn-lg" id="retakeQuizBtn">
                                                        Retake Exam
                                                    </button>
                                                </div>
                                            @else
                                                <a href="{{ route('staff.show_quiz', $module->id) }}" class="btn btn-primary btn-lg" id="takeQuizBtn">
                                                    Take Quiz
                                                </a>
                                            @endif
                                        </div>

                                        <!-- Confirmation Modal -->
                                        <div class="modal fade" id="retakeConfirmModal" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-warning">
                                                        <h5 class="modal-title">Confirm Retake Exam</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p>Are you sure you want to retake this exam? Your previous result will be deleted.</p>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="button" class="btn btn-warning" id="confirmRetakeBtn">Yes, Retake Exam</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('scripts')
<script>
@php
    $moduleResult = \App\Models\ModuleResult::where('user_id', auth()->id())
        ->where('module_id', $module->id)
        ->first();
@endphp
$(document).ready(function() {
    $('.video-link').click(function(e) {
        e.preventDefault();
        
        // Remove active class from all links
        $('.video-link').removeClass('active');
        
        // Add active class to clicked link
        $(this).addClass('active');
        
        // Get video index
        const videoIndex = $(this).data('video-index');
        
        // Hide all video frames
        $('.video-frame').addClass('d-none');
        
        // Show selected video frame
        $(`.video-frame[data-video-index="${videoIndex}"]`).removeClass('d-none');
    });

    // Handle Retake Quiz button click
    $('#retakeQuizBtn').click(function() {
        $('#retakeConfirmModal').modal('show');
    });

    // Handle confirmation of retake
    $('#confirmRetakeBtn').click(function() {
        const btn = $(this);
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Processing...');

        // Send AJAX request to delete previous result
        $.ajax({
            url: '{{ route("staff.retake_quiz", ["module" => $module->id]) }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    window.location.href = '{{ route("staff.show_quiz", ["module" => $module->id]) }}';
                } else {
                    alert(response.message || 'Error occurred while processing your request.');
                }
            },
            error: function(xhr) {
                alert('An error occurred. Please try again.');
                btn.prop('disabled', false).text('Yes, Retake Exam');
            }
        });
    });
});
</script>
@stop

@section('styles')
<style>
    .card-header {
        background-color: #2f47ba;
    }
    .card-titles {
        color: white;
    }
    
    .module-thumbnail {
        max-height: 300px;
        object-fit: cover;
        border-radius: 8px;
    }

    .embed-responsive {
        position: relative;
        width: 100%;
        padding-bottom: 56.25%; /* 16:9 Aspect Ratio */
    }
    
    .embed-responsive iframe {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border: 0;
    }
    
    .video-container {
        max-width: 800px;
        margin: 0 auto;
    }

    .video-navigation {
        max-width: 800px;
        margin: 0 auto;
    }

    .video-link {
        color: #2f47ba;
        transition: all 0.3s ease;
        font-weight: 500;
    }

    .video-link:hover {
        background-color: #e9ecef;
        color: #2f47ba;
    }

    .video-link.active {
        background-color: #2f47ba !important;
        color: white !important;
        border-color: #2f47ba !important;
    }

    .list-group-item {
        border-radius: 0 !important;
        border-left: none;
        border-right: none;
        padding: 1rem 1.25rem;
    }

    .list-group-item:first-child {
        border-top: none;
    }

    .list-group-item:last-child {
        border-bottom: none;
    }

    #takeQuizBtn {
        padding: 15px 40px;
        font-size: 1.2rem;
        background-color: #28a745;
        border-color: #28a745;
    }

    #takeQuizBtn:hover {
        background-color: #218838;
        border-color: #1e7e34;
    }

    .d-none {
        display: none !important;
    }
</style>
@stop


