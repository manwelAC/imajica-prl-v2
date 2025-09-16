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
                            <a href="{{ route('staff.take_test') }}" class="btn btn-primary">Back to Modules</a>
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
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($results as $result)
                                            <tr>
                                                <td>{{ $result->module->title }}</td>
                                                <td>{{ $result->correct_answers }}/{{ $result->total_questions }}</td>
                                                <td>{{ number_format(($result->correct_answers / $result->total_questions) * 100, 1) }}%</td>
                                                <td>
                                                    @php
                                                        $percentage = ($result->correct_answers / $result->total_questions) * 100;
                                                        if($percentage >= 75) {
                                                            $status = 'Passed';
                                                            $badgeClass = 'bg-success';
                                                        } else {
                                                            $status = 'Failed';
                                                            $badgeClass = 'bg-danger';
                                                        }
                                                    @endphp
                                                    <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                                                </td>
                                                <td>
                                                    <span class="badge {{ $percentage >= 75 ? 'bg-success' : 'bg-danger' }}">
                                                        {{ $percentage >= 75 ? 'Yes' : 'No' }}
                                                    </span>
                                                </td>
                                                <td>{{ $result->created_at->format('M d, Y h:i A') }}</td>
                                                <td>
                                                    @php
                                                        $percentage = ($result->correct_answers / $result->total_questions) * 100;
                                                    @endphp
                                                    @if($percentage >= 75)
                                                        <button type="button" 
                                                                class="btn btn-success btn-sm generate-module-cert"
                                                                data-module-id="{{ $result->module_id }}"
                                                                data-module-title="{{ $result->module->title }}"
                                                                data-completion-date="{{ $result->created_at->format('F d, Y') }}">
                                                            <i class="fas fa-certificate me-1"></i> Generate Certificate
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                        @if($results->count() > 0)
                                            <tr class="table-info fw-bold">
                                                <td>Overall Total</td>
                                                @php
                                                    $totalCorrect = $results->sum('correct_answers');
                                                    $totalQuestions = $results->sum('total_questions');
                                                    $overallPercentage = $totalQuestions > 0 ? ($totalCorrect / $totalQuestions) * 100 : 0;
                                                @endphp
                                                <td>{{ $totalCorrect }}/{{ $totalQuestions }}</td>
                                                <td>{{ number_format($overallPercentage, 1) }}%</td>
                                                <td colspan="3"></td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-info">No test results available.</div>
                        @endif



<!-- Module Certificate Modal -->
<div class="modal fade" id="moduleCertificateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Generate Module Certificate</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Your certificate will be generated with the following details:
                </div>
                <div class="mb-3">
                    <label class="form-label">Module Title</label>
                    <input type="text" class="form-control" id="moduleTitleDisplay" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" class="form-control" id="moduleFullName" 
                           value="{{ Auth::user()->firstName . ' ' . Auth::user()->lastName }}"
                           required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Completion Date</label>
                    <input type="text" class="form-control" id="moduleCompletionDate" readonly>
                </div>
                <div class="progress d-none">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" 
                         role="progressbar" style="width: 100%"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" id="generateModuleCertBtn">
                    <i class="fas fa-certificate me-2"></i>Generate Certificate
                </button>
                <a href="#" class="btn btn-primary d-none" id="downloadModuleCertBtn">
                    <i class="fas fa-download me-2"></i>Download Certificate
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Overall Certificate Modal -->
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
    .table-info {
        background-color: #e3f2fd !important;
    }
    .table-info td {
        font-size: 1.1em;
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

<script>
$(document).ready(function() {
    // Module Certificate Generation
    let moduleId, certificateUrl;

    $('.generate-module-cert').on('click', function() {
        const btn = $(this);
        moduleId = btn.data('module-id');
        const moduleTitle = btn.data('module-title');
        const completionDate = btn.data('completion-date');
        
        // Set modal values
        $('#moduleTitleDisplay').val(moduleTitle);
        $('#moduleCompletionDate').val(completionDate);
        
        // Show modal
        $('#moduleCertificateModal').modal('show');
    });

    $('#generateModuleCertBtn').on('click', function() {
        const btn = $(this);
        const modal = $('#moduleCertificateModal');
        const progressBar = modal.find('.progress');
        const downloadBtn = $('#downloadModuleCertBtn');
        const fullName = $('#moduleFullName').val().trim();
        
        if (!fullName) {
            Swal.fire('Error', 'Please enter your full name', 'error');
            return;
        }
        
        // Show progress
        progressBar.removeClass('d-none');
        btn.prop('disabled', true);
        downloadBtn.addClass('d-none');
        
        // Generate certificate
        $.ajax({
            url: '{{ route("staff.generate.module.certificate") }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            data: {
                fullName: fullName,
                moduleId: moduleId,
                moduleTitle: $('#moduleTitleDisplay').val(),
                completionDate: $('#moduleCompletionDate').val()
            },
            success: function(response) {
                if (response.success) {
                    // Hide the generation modal
                    $('#moduleCertificateModal').modal('hide');
                    
                    // Show success modal with download button
                    Swal.fire({
                        title: 'Certificate Generated!',
                        text: 'Your certificate has been generated successfully.',
                        icon: 'success',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fas fa-download"></i> Download Certificate',
                        cancelButtonText: 'Close'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Trigger download
                            window.location.href = response.certificateUrl;
                        }
                    });
                } else {
                    Swal.fire('Error', response.message || 'Failed to generate certificate', 'error');
                }
            },
            error: function(xhr) {
                Swal.fire('Error', 'Failed to generate certificate', 'error');
            },
            complete: function() {
                btn.prop('disabled', false);
                progressBar.addClass('d-none');
            }
        });
    });

    // Reset module certificate modal on close
    $('#moduleCertificateModal').on('hidden.bs.modal', function() {
        const modal = $(this);
        const progressBar = modal.find('.progress');
        const downloadBtn = $('#downloadModuleCertBtn');
        
        progressBar.addClass('d-none');
        downloadBtn.addClass('d-none');
        certificateUrl = null;
        moduleId = null;
    });

    // Overall Certificate Generation Handler
    function generateCertificate(e) {
        e.preventDefault();
        const fullName = $('#certificateFullName').val().trim();
        
        if (!fullName) {
            Swal.fire('Error', 'Please enter your full name for the certificate', 'error');
            return;
        }

        $.ajax({
            url: '{{ route("staff.generate.certificate") }}',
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
                let errorMessage = 'There was an error generating your certificate.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                Swal.fire('Error', errorMessage, 'error');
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
                    url: '{{ route("staff.test_results.compile") }}',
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
                            
                            let message = 'Your overall score is ' + response.percentage.toFixed(1) + '%<br>';
                            message += 'Status: <strong>' + response.status + '</strong>';
                            
                            Swal.fire({
                                title: 'Results Compiled!',
                                html: message,
                                icon: response.status === 'PASSED' ? 'success' : 'warning',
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
                        let errorMessage = 'There was an error compiling the results.';
                        if (xhr.responseJSON && xhr.responseJSON.error) {
                            errorMessage = xhr.responseJSON.error;
                        }
                        Swal.fire('Error', errorMessage, 'error');
                    }
                });
            }
        });
    });
});
</script>
@stop
