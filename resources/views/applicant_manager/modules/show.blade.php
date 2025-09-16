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
                        <h2 class="card-titles mb-0">{{ $module->title }}</h2>
                        <a href="{{ url('/create_module') }}" class="btn btn-light">Back to Create Module</a>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Video Section -->
                            <div class="col-md-8">
                                @php
                                    $embedCodes = json_decode($module->video_path, true);
                                    $videoTitles = isset($module->video_titles) ? json_decode($module->video_titles, true) : [];
                                    if (!is_array($embedCodes)) {
                                        $embedCodes = [$module->video_path];
                                    }
                                    if (!is_array($videoTitles) || count($videoTitles) !== count($embedCodes)) {
                                        $videoTitles = array_map(function($i) { return 'Video ' . ($i+1); }, array_keys($embedCodes));
                                    }
                                @endphp
                                <div class="mb-3">
                                    <ul class="nav nav-tabs" id="videoTabNav">
                                        @foreach($videoTitles as $i => $title)
                                            <li class="nav-item">
                                                <a href="#" class="nav-link video-link @if($i === 0) active @endif" data-video-index="{{ $i }}">{{ $title }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                                <div class="video-container mb-4">
                                    @foreach($embedCodes as $index => $embedCode)
                                        <div class="embed-responsive video-frame mb-3 @if($index !== 0) d-none @endif" data-video-index="{{ $index }}">
                                            {!! $embedCode !!}
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            
                            <!-- Module Info Section -->
                            <div class="col-md-4">
                                <div class="module-info">
                                    <h4>Description</h4>
                                    <p>{{ $module->description }}</p>
                                    
                                    @if(isset($quizTaken) && $quizTaken)
                                        <div class="alert alert-info">
                                            You have already taken this quiz. View your results in the Test Results page.
                                        </div>
                                        <div class="btn-group">
                                            <a href="{{ route('applicant.test_results') }}" class="btn btn-primary">
                                                View Test Results
                                            </a>
                                            <button type="button" class="btn btn-warning" id="retakeQuizBtn">
                                                Retake Exam
                                            </button>
                                        </div>
                                    @else
                                        <!-- Applicant Manager should not be allowed to take the quiz -->
                                        <button type="button" class="btn btn-secondary" id="notAuthorizedBtn">Take Quiz</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Retake Confirmation Modal -->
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
                <button type="button" class="btn btn-warning" id="confirmRetakeBtn" >Yes, Retake Exam</button>
            </div>
        </div>
    </div>
</div>
<!-- Not Authorized Modal -->
<div class="modal fade" id="notAuthorizedModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Not Authorized</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>You are not authorized to take the test. Only applicants, staff, and manager are allowed to.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="$('#notAuthorizedModal').modal('hide');">Close</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('styles')
<style>
    .card-header {
        background-color: #2f47ba;
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .video-container {
        position: relative;
        width: 100%;
        padding-bottom: 56.25%;
        height: 0;
    }
    .embed-responsive {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
    }
    .embed-responsive iframe {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border: 0;
    }
    .module-info {
        background-color: #f8f9fa;
        padding: 20px;
        border-radius: 5px;
    }
</style>
@stop

@section('scripts')
<script>
$(document).ready(function() {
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

    // Handle video navigation if multiple videos exist
    $(document).on('click', '.video-link', function(e) {
        e.preventDefault();
        const videoIndex = $(this).data('video-index');
        $('.video-frame').addClass('d-none');
        $('.video-frame[data-video-index="' + videoIndex + '"]').removeClass('d-none');
        $('.video-link').removeClass('active');
        $(this).addClass('active');
    });

    // Show not-authorized modal for applicant managers
    $('#notAuthorizedBtn').click(function() {
        $('#notAuthorizedModal').modal('show');
    });
});
</script>
@stop
