@extends('layouts.front-app')

@section('title')
    {{ $module->title }} - Quiz
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-titles">{{ $module->title }} - Quiz</h2>
                        <a href="{{ route('manager.start_module', $module->id) }}" class="btn btn-primary">Back to Module</a>
                    </div>
                    <div class="card-body">
                        <form id="quizForm" class="quiz-content">
                            @csrf
                            <meta name="csrf-token" content="{{ csrf_token() }}">
                            <div class="quiz-questions">
                                @foreach($module->quiz as $index => $question)
                                    <div class="question-card mb-4">
                                        <h5 class="mb-3">Question {{ $index + 1 }}: {{ $question['question'] }}</h5>
                                        @if($question['type'] === 'multiple_choice')
                                            @foreach($question['choices'] as $choice)
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="radio" 
                                                           name="answers[{{ $index }}]" 
                                                           id="q{{ $index }}_{{ $loop->index }}"
                                                           value="{{ $choice }}">
                                                    <label class="form-check-label" for="q{{ $index }}_{{ $loop->index }}">
                                                        {{ $choice }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        @else
                                            <div class="form-group">
                                                <input type="text" class="form-control" 
                                                       name="answers[{{ $index }}]" 
                                                       placeholder="Your answer">
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            <button type="submit" class="btn btn-primary">Submit Quiz</button>
                        </form>

<!-- Result Modal -->
<div class="modal fade" id="resultModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Quiz Results</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center">
                    <h3 id="scoreDisplay"></h3>
                    <div id="resultMessage" class="mt-3"></div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="{{ route('manager-test') }}" class="btn btn-primary">Back to Modules</a>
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

    .question-card {
        border: 1px solid #e3e3e3;
        padding: 20px;
        border-radius: 8px;
    }

    .question-text {
        font-size: 1.1rem;
        color: #2f3542;
    }

    .score-display {
        font-size: 2rem;
        font-weight: bold;
        color: #2f47ba;
        margin: 15px 0;
    }

    .progress {
        height: 20px;
    }

    .progress-bar {
        background-color: #2f47ba;
        transition: width 0.3s ease;
    }
</style>
@stop

@section('scripts')
<script>
$(document).ready(function() {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    
    $('#quizForm').on('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Submitting...');
        
        $.ajax({
            url: '{{ route("modules.submit_quiz", $module->id) }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                if (response.success) {
                    const percentage = response.score.percentage.toFixed(1);
                    const scoreText = `${response.score.correct}/${response.score.total} (${percentage}%)`;
                    let resultMessage = '';
                    
                    if (percentage >= 80) {
                        resultMessage = '<div class="alert alert-success">Congratulations! You passed the quiz!</div>';
                    } else {
                        resultMessage = '<div class="alert alert-warning">You need to score at least 80% to pass. Try reviewing the module again.</div>';
                    }
                    
                    $('#scoreDisplay').text(scoreText);
                    $('#resultMessage').html(resultMessage);
                    $('#resultModal').modal('show');
                }
            },
            error: function(xhr) {
                console.error('Quiz submission error:', xhr);
                let errorMessage = 'There was an error submitting your quiz. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                
                // Create or update error alert
                $('.alert-danger').remove(); // Remove any existing error alerts
                const errorAlert = $('<div class="alert alert-danger alert-dismissible fade show" role="alert">' +
                    errorMessage +
                    '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
                    '</div>');
                $('#quizForm').prepend(errorAlert);
            },
            complete: function() {
                submitBtn.prop('disabled', false).text('Submit Quiz');
            }
        });
    });
});
</script>
@stop
