@extends('layouts.front-app')

@section('title')
    {{ $module->title }} - Quiz
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-titles">{{ $module->title }} - Quiz</h2>
                        <a href="{{ route('applicant.start_module', ['module' => $module->id]) }}" class="btn btn-light">Back to Module</a>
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
                            <div class="text-center">
                                <button type="submit" class="btn btn-primary btn-lg">Submit Quiz</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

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
                <a href="{{ route('take_test') }}" class="btn btn-primary">Back to Modules</a>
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
        margin: 0;
    }
    .card-header .btn-light {
        color: #2f47ba;
        border: 1px solid #fff;
        background-color: #fff;
    }
    .card-header .btn-light:hover {
        background-color: #f8f9fa;
        border-color: #f8f9fa;
    }
    .quiz-content {
        max-width: 800px;
        margin: 0 auto;
    }
    .question-card {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
    }
    .form-check-input:checked {
        background-color: #2f47ba;
        border-color: #2f47ba;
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
        
        // Check if all questions are answered
        const unansweredQuestions = [];
        $('.question-card').each(function(index) {
            const questionNum = index + 1;
            const hasAnswer = $(this).find('input[type="radio"]:checked').length > 0 || 
                            $(this).find('input[type="text"]').val().trim() !== '';
            
            if (!hasAnswer) {
                unansweredQuestions.push(questionNum);
            }
        });

        if (unansweredQuestions.length > 0) {
            alert('Please answer all questions. Unanswered questions: ' + unansweredQuestions.join(', '));
            return;
        }
        
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Submitting...');
        
        $.ajax({
            url: '{{ route("modules.submit_quiz", $module->id) }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                if (response.success) {
                    const correct = parseInt(response.score.correct) || 0;
                    const total = parseInt(response.score.total) || 1;
                    const percentage = ((correct / total) * 100).toFixed(1);
                    const scoreText = `${correct}/${total} (${percentage}%)`;
                    let resultMessage = '';
                    let resultClass = percentage >= 80 ? 'success' : 'danger';
                    
                    if (percentage >= 80) {
                        resultMessage = '<div class="alert alert-success">' +
                            '<h4 class="alert-heading">Congratulations! You passed the quiz!</h4>' +
                            `<p>You scored ${scoreText}</p>` +
                            '</div>';
                    } else {
                        resultMessage = '<div class="alert alert-danger">' +
                            '<h4 class="alert-heading">Quiz Not Passed</h4>' +
                            `<p>You scored ${scoreText}. You need to score at least 80% to pass.</p>` +
                            '<p>Please review the module material and try again.</p>' +
                            '</div>';
                    }
                    
                    $('#scoreDisplay').html(`<span class="text-${resultClass}">${scoreText}</span>`);
                    $('#resultMessage').html(resultMessage);
                    $('#resultModal').modal('show');
                    
                    // Close modal and redirect after 3 seconds
                    setTimeout(function() {
                        $('#resultModal').modal('hide');
                        window.location.href = '{{ route("test_results") }}';
                    }, 3000);
                }
            },
            error: function(xhr) {
                console.error('Quiz submission error:', xhr);
                let errorMessage = 'There was an error submitting your quiz. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                alert(errorMessage);
            },
            complete: function() {
                submitBtn.prop('disabled', false).text('Submit Quiz');
            }
        });
    });
});
</script>
@stop
