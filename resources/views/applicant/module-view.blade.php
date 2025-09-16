@extends('layouts.front-app')

@section('title')
    {{ $module->title }}
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-titles">{{ $module->title }}</h2>
                    </div>
                    @if(session('error'))
                    <div class="alert alert-danger m-3">
                        {{ session('error') }}
                    </div>
                    @endif
                    <div class="card-body p-0">
                        <div class="row g-0">
                            <!-- Sidebar -->
                            <div class="col-md-3 border-end">
                                <div class="video-list p-3">
                                    <!-- Module Title -->
                                    <div class="module-sidebar-title mb-4">
                                        <h5>{{ $module->title }}</h5>
                                    </div>

                                    @php
                                        $embedCodes = json_decode($module->video_path, true);
                                        $videoTitles = json_decode($module->video_titles, true);
                                        
                                        // Handle case where video_path is a single string
                                        if (!is_array($embedCodes)) {
                                            $embedCodes = [$module->video_path];
                                        }
                                        
                                        if (!is_array($videoTitles)) {
                                            $videoTitles = array_map(function($index) {
                                                return "Video " . ($index + 1);
                                            }, array_keys($embedCodes));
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
                                                    return stripslashes($code);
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
                                    </div>

                                    <!-- Description Section -->
                                    <div class="module-description mb-4">
                                        <h4>Description</h4>
                                        <p>{{ $module->description }}</p>
                                    </div>

                                    <!-- Quiz Status and Buttons -->
                                    <div class="text-center">
                                        @if(isset($quizTaken) && $quizTaken)
                                            <div class="alert alert-info mb-3">
                                                You have already taken this quiz. View your results in the Test Results page.
                                            </div>
                                            <div class="btn-group">
                                                <a href="{{ route('test_results') }}" class="btn btn-primary btn-lg">
                                                    View Test Results
                                                </a>
                                                <button type="button" class="btn btn-warning btn-lg" id="retakeQuizBtn">
                                                    Retake Exam
                                                </button>
                                            </div>
                                        @else
                                            <a href="{{ route('modules.quiz', $module->id) }}" class="btn btn-primary btn-lg">Take Quiz</a>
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

@section('styles')
<style>
    .card-header {
        background-color: #2f47ba;
    }
    .card-titles {
        color: white;
    }
    .video-container {
        max-width: 800px;
        margin: 0 auto;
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
    .module-description {
        max-width: 800px;
        margin: 0 auto;
    }
    .video-list {
        background-color: #f8f9fa;
        min-height: 100%;
    }
    .module-sidebar-title {
        color: #2f47ba;
        padding-bottom: 1rem;
        border-bottom: 1px solid #dee2e6;
    }
    .module-sidebar-title h5 {
        margin: 0;
        font-weight: 600;
        line-height: 1.4;
    }
    .video-link {
        color: #444;
        border-radius: 4px;
        transition: all 0.3s ease;
    }
    .video-link:hover {
        background-color: #e9ecef;
        color: #2f47ba;
    }
    .video-link.active {
        background-color: #2f47ba;
        color: white;
    }
    .video-title {
        border-bottom: 1px solid #dee2e6;
    }
    .video-title:last-child {
        border-bottom: none;
    }
    .content-area {
        min-height: 600px;
    }
</style>
@stop

@section('scripts')
<script>
$(document).ready(function() {
    // Handle video link clicks
    $('.video-link').click(function(e) {
        e.preventDefault();
        
        // Get the video index
        const videoIndex = $(this).data('video-index');
        
        // Hide all videos and show the selected one
        $('.video-frame').addClass('d-none');
        $('.video-frame[data-video-index="' + videoIndex + '"]').removeClass('d-none');
        
        // Update active state of links
        $('.video-link').removeClass('active');
        $(this).addClass('active');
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
            url: '{{ route("modules.retake_quiz", ["module" => $module->id]) }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    window.location.href = '{{ route("modules.quiz", ["module" => $module->id]) }}';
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
