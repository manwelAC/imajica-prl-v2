@extends('layouts.front-app')

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-titles">Test Results</h2>
                        <div>
                            <button type="button" class="btn btn-success me-2" id="compileResults">
                                <i class="fas fa-compress-arrows-alt"></i> Compile All Results
                            </button>
                            <a href="{{ route('manager-test') }}" class="btn btn-primary">Back to Modules</a>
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
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $totalCorrectAnswers = 0;
                                            $totalQuestions = 0;
                                        @endphp
                                        @foreach($results as $result)
                                        @php
                                            // Include all results (passed and failed) in the overall totals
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
                                            <td>
                                                {{ $result->created_at->format('M d, Y h:i A') }}
                                                @if($percentage >= 75)
                                                    <button type="button" 
                                                            class="btn btn-sm btn-success ms-2 generate-module-cert"
                                                            data-module-title="{{ $result->module->title }}"
                                                            data-completion-date="{{ $result->created_at->format('F d, Y') }}">
                                                        <i class="fas fa-certificate"></i> Get Certificate
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                        
                                        @if($results->count() > 0)
                                        <tr class="table-info">
                                            <td><strong>Overall Total</strong></td>
                                            <td><strong>{{ $totalCorrectAnswers }}/{{ $totalQuestions }}</strong></td>
                                            <td><strong>{{ $totalQuestions > 0 ? number_format(($totalCorrectAnswers / $totalQuestions) * 100, 1) : '0' }}%</strong></td>
                                            <td colspan="3"></td>
                                        </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-info">No test results available.</div>
                        @endif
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
<!-- Include jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Include Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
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
                <h5 class="modal-title" id="certificateModalLabel">Generate Your Certificate</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Please enter your name exactly as you want it to appear on the certificate.
                </div>
                <form id="certificateForm" onsubmit="return false;">
                    <div class="mb-3">
                        <label for="certificateFullName" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="certificateFullName" name="fullName" 
                               value="{{ Auth::user()->firstName . ' ' . Auth::user()->middleName . ' ' . Auth::user()->lastName }}" 
                               required
                               pattern="[A-Za-z .]+"
                               title="Please enter a valid name (letters, spaces, and dots only)">
                        <small class="text-muted">This name will appear on your certificate</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date of Completion</label>
                        <input type="text" class="form-control" value="{{ now()->format('F d, Y') }}" readonly>
                        <small class="text-muted">This is automatically set to today's date</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" id="generateCertificate">
                    <i class="fas fa-certificate me-2"></i>Generate Certificate
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Certificate Generation Handler
    function generateCertificate(e) {
        e.preventDefault();
        const fullName = $('#certificateFullName').val().trim();
        
        if (!fullName) {
            Swal.fire('Error', 'Please enter your full name for the certificate', 'error');
            return;
        }

        $.ajax({
            url: '{{ route("manager.generate.certificate") }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            data: {
                fullName: fullName
            },
            beforeSend: function() {
                $('#generateCertificate').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Generating...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Your certificate has been generated successfully!',
                        icon: 'success',
                        confirmButtonText: 'Download Certificate'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Create a temporary link to trigger the download
                            const link = document.createElement('a');
                            link.href = response.certificateUrl;
                            link.setAttribute('download', '');
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        }
                    });
                    $('#certificateModal').modal('hide');
                } else {
                    Swal.fire('Error', response.message || 'Failed to generate certificate', 'error');
                }
            },
            error: function(xhr) {
                console.error('Certificate generation error:', xhr.responseText);
                Swal.fire('Error', 'There was an error generating your certificate. Please try again.', 'error');
            },
            complete: function() {
                $('#generateCertificate').prop('disabled', false).html('<i class="fas fa-certificate me-2"></i>Generate Certificate');
            }
        });
    }

    // Handle certificate generation button click
    $('#generateCertificate').on('click', function(e) {
        generateCertificate(e);
    });

    // Handle certificate form submission
    $('#certificateForm').on('submit', function(e) {
        generateCertificate(e);
    });

    // Compile Results Handler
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
                    url: '{{ route("manager.test_results.compile") }}',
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
                                        <p class="small text-muted">Note: Only passing modules (≥80%) were included in the compilation.</p>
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

    // Handle module certificate generation
    $(document).on('click', '.generate-module-cert', function() {
        const moduleTitle = $(this).data('module-title');
        const completionDate = $(this).data('completion-date');
        const fullName = '{{ Auth::user()->firstName . ' ' . Auth::user()->middleName . ' ' . Auth::user()->lastName }}';

        $.ajax({
            url: '{{ route("manager.generate.module.certificate") }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            data: {
                fullName: fullName,
                moduleTitle: moduleTitle,
                completionDate: completionDate
            },
            beforeSend: function() {
                Swal.fire({
                    title: 'Generating Certificate',
                    html: 'Please wait...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Your module certificate has been generated successfully!',
                        icon: 'success',
                        confirmButtonText: 'Download Certificate'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Create a temporary link to trigger the download
                            const link = document.createElement('a');
                            link.href = response.certificateUrl;
                            link.setAttribute('download', '');
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        }
                    });
                } else {
                    Swal.fire('Error', response.message || 'Failed to generate module certificate', 'error');
                }
            },
            error: function(xhr) {
                console.error('Module certificate generation error:', xhr.responseText);
                Swal.fire('Error', 'There was an error generating your module certificate. Please try again.', 'error');
            }
        });
    });
});
</script>
@stop
