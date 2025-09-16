
@extends('layouts.front-app')

@section('title')
    Test Results
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12 mb-4">
                <div class="row">
                    <div class="col-xl-12 col-sm-12 col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h2 class="card-titles">Test Results</h2>
                                <div>
                                    <button type="button" class="btn btn-success me-2" id="compileResults">
                                        <i class="fas fa-compress-arrows-alt"></i> Compile All Results
                                    </button>
                                    <a href="{{ route('take_test') }}" class="btn btn-primary">Back to Modules</a>
                                </div>
                            </div>
                            <div class="card-body">
                                @if($results->count() > 0)
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Module</th>
                                                <th>Score</th>
                                                <th>Percentage</th>
                                                <th>Status</th>
                                                <th>Will Count in Compilation</th>
                                                <th>Completion Date</th>
                                                <th>Certificate</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
                                                $totalCorrectAnswers = 0;
                                                $totalQuestions = 0;
                                            @endphp
                                            @foreach($results as $result)
                                            @php
                                                $totalCorrectAnswers += $result->correct_answers;
                                                $totalQuestions += $result->total_questions;
                                                $percentage = ($result->correct_answers / $result->total_questions) * 100;
                                                $status = $percentage >= 75 ? 'Passed' : 'Failed';
                                                $badgeClass = $percentage >= 75 ? 'bg-success' : 'bg-danger';
                                            @endphp
                                            <tr>
                                                <td>{{ $result->module->title }}</td>
                                                <td>{{ $result->correct_answers }}/{{ $result->total_questions }}</td>
                                                <td>{{ number_format($percentage, 1) }}%</td>
                                                <td>
                                                    <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                                                </td>
                                                <td>
                                                    <span class="badge {{ $badgeClass }}">
                                                        {{ $percentage >= 75 ? 'Yes' : 'No' }}
                                                    </span>
                                                </td>
                                                <td>{{ $result->created_at->format('M d, Y h:i A') }}</td>
                                                <td>
                                                    @if($percentage >= 75)
                                                        <button type="button" 
                                                                class="btn btn-sm btn-success download-certificate" 
                                                                data-module-title="{{ $result->module->title }}"
                                                                data-completion-date="{{ $result->created_at->format('F d, Y') }}"
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#certificateModal">
                                                            <i class="fas fa-certificate"></i> Download Certificate
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                            
                                            @if($results->count() > 0)
                                            <tr class="table-info">
                                                <td><strong>Overall Total</strong></td>
                                                <td><strong>{{ $totalCorrectAnswers }}/{{ $totalQuestions }}</strong></td>
                                                <td><strong>{{ number_format(($totalCorrectAnswers / $totalQuestions) * 100, 1) }}%</strong></td>
                                                <td colspan="3"></td>
                                            </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                                @else
                                    <div class="alert alert-info">No test results available.</div>
                                @endif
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
        margin: 0;
    }
    .table th {
        background-color: #f8f9fa;
        color: #2f47ba;
        font-weight: 600;
    }
    .table td {
        vertical-align: middle;
    }
    .badge {
        padding: 5px 10px;
        font-size: 0.85rem;
        color: white !important;
        font-weight: 500;
    }
    .bg-success {
        background-color: #28a745 !important;
    }
    .bg-danger {
        background-color: #dc3545 !important;
    }
</style>
@stop

@section('scripts')
<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Include Toastr -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

<!-- Certificate Modal -->
<div class="modal fade" id="certificateModal" tabindex="-1" aria-labelledby="certificateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="certificateModalLabel">Generate Module Certificate</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Please verify your name as it will appear on the certificate.
                </div>
                <form id="certificateForm">
                    <div class="mb-3">
                        <label for="certificateFullName" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="certificateFullName" name="fullName" 
                               value="{{ auth()->user()->firstName . ' ' . auth()->user()->middleName . ' ' . auth()->user()->lastName }}" 
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Module Title</label>
                        <input type="text" class="form-control" id="moduleTitle" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date of Completion</label>
                        <input type="text" class="form-control" id="completionDate" readonly>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" form="certificateForm" class="btn btn-success" id="generateCertificateBtn">
                    <i class="fas fa-certificate"></i> Generate Certificate
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Handle certificate modal data
    $(document).on('click', '.download-certificate', function() {
        // Get data from button attributes
        const moduleTitle = $(this).data('module-title');
        const completionDate = $(this).data('completion-date');
        
        // Set values in the modal
        $('#moduleTitle').val(moduleTitle);
        $('#completionDate').val(completionDate);
        
        // Show the modal
        $('#certificateModal').modal('show');
    });

    // Handle certificate generation
    $('#certificateForm').on('submit', function(e) {
        e.preventDefault();
        console.log('Form submitted');
        
        const data = {
            fullName: $('#certificateFullName').val(),
            moduleTitle: $('#moduleTitle').val(),
            completionDate: $('#completionDate').val()
        };
        
        console.log('Sending data:', data);

        $.ajax({
            url: '{{ route("applicant.generate.module.certificate") }}',
            type: 'POST',
            data: data,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            beforeSend: function() {
                $('#generateCertificateBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generating...');
            },
            success: function(response) {
                console.log('Certificate generation response:', response);
                if (response.success && response.certificateUrl) {
                    // Close modal first
                    $('#certificateModal').modal('hide');
                    
                    // Show success message and trigger download
                    Swal.fire({
                        title: 'Success!',
                        text: 'Your certificate has been generated successfully!',
                        icon: 'success',
                        showCancelButton: false,
                        confirmButtonText: 'Download Certificate'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = response.certificateUrl;
                        }
                    });
                } else {
                    Swal.fire('Error', response.message || 'Failed to generate certificate', 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error('Ajax error:', {
                    status: status,
                    error: error
                });
                
                // Try to parse error message if it's JSON
                let errorMessage = 'Failed to generate certificate. Please try again.';
                try {
                    const errorResponse = JSON.parse(xhr.responseText);
                    if (errorResponse.message) {
                        errorMessage = errorResponse.message;
                    }
                } catch (e) {
                    // If parsing fails, use default message
                }
                
                Swal.fire({
                    title: 'Error',
                    text: errorMessage,
                    icon: 'error'
                });
            },
            complete: function() {
                $('#generateCertificateBtn').prop('disabled', false)
                    .html('<i class="fas fa-certificate"></i> Generate Certificate');
            }
        });
    });

    $('#compileResults').on('click', function() {
        Swal.fire({
            title: 'Compile Results?',
            text: 'Only modules with passing scores (75% or higher) will be counted in the final compilation.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, compile results',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("applicant.test-results.compile") }}',
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        user_id: '{{ auth()->id() }}',
                        role_id: '{{ auth()->user()->role_id }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            toastr.success('Results compiled successfully');
                            
                            Swal.fire({
                                title: 'Results Compiled',
                                html: `
                                    <div class="text-start">
                                        <p><strong>Total Correct Answers:</strong> ${response.total_correct_answers}</p>
                                        <p><strong>Total Questions:</strong> ${response.total_questions}</p>
                                        <p><strong>Overall Percentage:</strong> ${response.percentage.toFixed(1)}%</p>
                                        <hr>
                                        <p class="small text-muted">Note: Only passing modules (≥75%) were included in the compilation.</p>
                                    </div>
                                `,
                                icon: 'success',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Error', response.error || 'Error compiling results', 'error');
                        }
                    },
                    error: function(xhr) {
                        console.error('Compilation error:', xhr.responseText);
                        Swal.fire('Error', 'There was an error compiling the results. Please try again.', 'error');
                    }
                });
            }
        });
    });
});
</script>
@stop