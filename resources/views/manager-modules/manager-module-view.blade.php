@extends('layouts.front-app')

@push('head')
<link rel="stylesheet" href="{{ url('/public/assets/css/style.css') }}">
<link rel="stylesheet" href="{{ url('/public/assets/css/style2.css') }}">
@endpush

@section('title')
    {{ $module->title }}
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row justify-content-center">
            <div class="col-xl-12 col-sm-12 col-12">
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-titles mb-0">{{ $module->title }}</h2>
                        <a href="{{ route('manager.take_test') }}" class="btn btn-light">Back to Modules</a>
                    </div>
                    <div class="card-body p-0">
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
                                                        if (is_string($code)) {
                                                            // Remove any file:// protocol
                                                            $code = preg_replace('/file:\/\/[^"\']+/', '', $code);
                                                            // Ensure proper YouTube embed URL
                                                            $code = str_replace('youtube.com/embed/', 'youtube.com/embed/', $code);
                                                            // Add missing allow attributes for YouTube
                                                            if (strpos($code, 'youtube.com/embed/') !== false && strpos($code, 'allow=') === false) {
                                                                $code = str_replace('></iframe>', ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>', $code);
                                                            }
                                                            return $code;
                                                        }
                                                        return $code;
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
                                    <div class="alert alert-info mb-3">
                                        You have already taken this quiz. View your results in the Test Results page.
                                    </div>
                                    <div class="btn-group">
                                        <a href="{{ route('manager.test_results') }}" class="btn btn-success btn-lg">
                                            View Test Results
                                        </a>
                                        <button type="button" class="btn btn-warning btn-lg" id="retakeQuizBtn">
                                            Retake Exam
                                        </button>
                                    </div>
                                @else
                                    <button type="button" id="takeQuizBtn" class="btn btn-primary btn-lg">
                                        Take Quiz
                                    </button>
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
@stop

@section('styles')
<style>
    .card {
        border: none;
        border-radius: 15px;
        overflow: hidden;
    }
    
    .card-header {
        background-color: #2f47ba;
        padding: 1rem 1.5rem;
        border-bottom: none;
    }
    
    .card-titles {
        color: white;
        font-size: 1.5rem;
        font-weight: 600;
    }
    
    .module-content {
        background: #fff;
    }
    
    .module-thumbnail {
        max-height: 300px;
        object-fit: cover;
        border-radius: 8px;
    }

    /* Video Container Styles */
    .embed-responsive {
        position: relative;
        width: 100%;
        padding-bottom: 56.25%;
        background: #f8f9fa;
        border-radius: 8px;
        overflow: hidden;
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
        padding: 2rem;
    }

    /* Sidebar Styles */
    .video-list {
        background: #f8f9fa;
        height: 100%;
        min-height: 400px;
    }
    
    .module-sidebar-title {
        padding-bottom: 1rem;
        border-bottom: 2px solid #e9ecef;
    }
    
    .video-link {
        color: #2f47ba;
        transition: all 0.3s ease;
        border-radius: 8px;
        padding: 0.75rem 1rem !important;
    }

    .video-link:hover {
        background-color: rgba(47, 71, 186, 0.1);
        color: #2f47ba;
    }

    .video-link.active {
        background-color: #2f47ba;
        color: white;
    }

    /* Quiz Button Styles */
    #takeQuizBtn {
        padding: 1rem 3rem;
        font-size: 1.1rem;
        border-radius: 8px;
        background-color: #2f47ba;
        border: none;
        transition: all 0.3s ease;
    }

    #takeQuizBtn:hover {
        background-color: #243797;
        transform: translateY(-1px);
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    .d-none {
        display: none !important;
    }
    
    .module-description {
        padding: 2rem;
        background: #f8f9fa;
        border-radius: 8px;
        margin-top: 2rem;
    }

    .content-area {
        background: white;
        min-height: 600px;
    }
</style>
@stop

@section('scripts')
<script>
$(document).ready(function() {
    $('#takeQuizBtn').click(function() {
        window.location.href = "{{ route('manager.show_quiz', $module->id) }}";
    });

    // Video switching functionality
    $('.video-link').click(function(e) {
        e.preventDefault();
        const videoIndex = $(this).data('video-index');
        
        // Update active state of navigation items
        $('.video-link').removeClass('active');
        $(this).addClass('active');
        
        // Show selected video, hide others
        $('.video-frame').addClass('d-none');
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
            url: '{{ route("manager.retake_quiz", ["module" => $module->id]) }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    window.location.href = '{{ route("manager.show_quiz", ["module" => $module->id]) }}';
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
