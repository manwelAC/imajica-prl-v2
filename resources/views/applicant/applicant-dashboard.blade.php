@extends('layouts.front-app')

@section('title')
    Applicant Dashboard
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12 mb-4">
                <div class="row">
                    <div class="col-xl-12 col-sm-12 col-12">
                        <div class="card">
                            <div class="card-header">
                                <h2 class="card-titles">Welcome to your Applicant Dashboard</h2>
                            </div>
                            <div class="card-body">
                                <!-- User Profile Section -->
                                <div class="row">
                                    <div class="col-md-4">
                                        <!-- Profile Picture -->
                                        <div class="text-center mb-4">
                                            <img src="{{ Auth::user()->profile_picture ?? 'https://via.placeholder.com/150' }}" 
                                                 alt="Profile Picture" 
                                                 class="rounded-circle img-thumbnail" 
                                                 style="width: 150px; height: 150px; object-fit: cover;">
                                            <div class="mt-3">
                                                <button class="btn btn-sm btn-outline-primary">Change Photo</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="name">Full Name</label>
                                                    <input type="text" class="form-control" id="name" 
                                                           value="{{ Auth::user()->name ?? 'N/A' }}" readonly>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="age">Age</label>
                                                    <input type="text" class="form-control" id="age" 
                                                           value="{{ \Carbon\Carbon::parse(Auth::user()->birthday)->age ?? 'N/A' }}" readonly>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="birthday">Birthday</label>
                                                    <input type="text" class="form-control" id="birthday" 
                                                           value="{{ Auth::user()->birthday ? \Carbon\Carbon::parse(Auth::user()->birthday)->format('F j, Y') : 'N/A' }}" readonly>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="gender">Gender</label>
                                                    <input type="text" class="form-control" id="gender" 
                                                           value="{{ Auth::user()->gender ?? 'N/A' }}" readonly>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="contact">Contact Number</label>
                                                    <input type="text" class="form-control" id="contact" 
                                                           value="{{ Auth::user()->phone ?? 'N/A' }}" readonly>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="email">Email Address</label>
                                                    <input type="text" class="form-control" id="email" 
                                                           value="{{ Auth::user()->email ?? 'N/A' }}" readonly>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <button class="btn btn-primary" id="editProfileBtn">Edit Profile</button>
                                        </div>
                                    </div>
                                </div>
                                <!-- End User Profile Section -->

                                <!-- Certificate Section -->
                                @php
                                    $totalModules = App\Models\Module::where('category', 'applicant')->count();
                                    $moduleResults = App\Models\ModuleResult::where('user_id', Auth::id())->get();
                                    $completedModules = $moduleResults->count();
                                    
                                    // Check for compiled results
                                    $compiledResult = App\Models\CompileModule::where('user_id', Auth::id())
                                        ->latest()
                                        ->first();
                                    
                                    $canGetCertificate = $compiledResult && $compiledResult->status === 'Passed';
                                    $overallPercentage = $compiledResult ? $compiledResult->total_percentage : 0;
                                @endphp

                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="card">
                                            <div class="card-body">
                                                <h4 class="mb-3">Training Progress</h4>
                                                <div class="progress mb-3" style="height: 20px;">
                                                    @php
                                                        $progressPercentage = $totalModules > 0 ? ($completedModules / $totalModules) * 100 : 0;
                                                    @endphp
                                                    <div class="progress-bar bg-success progress-bar-animated progress-bar-striped" 
                                                         role="progressbar" 
                                                         data-progress="{{ $progressPercentage }}"
                                                         aria-valuenow="{{ $progressPercentage }}" 
                                                         aria-valuemin="0" 
                                                         aria-valuemax="100">
                                                        {{ round($progressPercentage) }}%
                                                    </div>
                                                </div>
                                                <p>Completed {{ $completedModules }} out of {{ $totalModules }} modules</p>
                                                
                                                @if($completedModules >= $totalModules)
                                                    @if($canGetCertificate)
                                                        <div class="alert alert-success" role="alert">
                                                            <h4 class="alert-heading"><i class="fas fa-trophy me-2"></i>Congratulations!</h4>
                                                            <p>You have successfully completed all required modules with passing scores! You are now eligible to receive your certificate.</p>
                                                            <p><strong>Overall Score: {{ number_format($overallPercentage, 1) }}%</strong></p>
                                                            <hr>
                                                            <button type="button" class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#certificateModal">
                                                                <i class="fas fa-certificate me-2"></i>Generate Your Certificate
                                                            </button>
                                                        </div>
                                                    @else
                                                        <div class="alert alert-danger" role="alert">
                                                            <h4 class="alert-heading"><i class="fas fa-times-circle me-2"></i>Training Not Passed</h4>
                                                            <p>You have completed all modules, but some scores are below the required 75% passing mark.</p>
                                                            <p><strong>Overall Score: {{ number_format($overallPercentage, 1) }}%</strong></p>
                                                            <hr>
                                                            <p class="mb-0">Unfortunately, modules cannot be retaken. Please contact your administrator for further guidance.</p>
                                                        </div>
                                                    @endif
                                                @else
                                                    <div class="alert alert-info" role="alert">
                                                        <h4 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Keep Going!</h4>
                                                        <p>Complete all modules with a minimum score of 75% to receive your certificate.</p>
                                                        <p>Progress: {{ $completedModules }} of {{ $totalModules }} modules completed</p>
                                                        @if($completedModules > 0)
                                                            <p>Current Overall Score: {{ number_format($overallPercentage, 1) }}%</p>
                                                        @endif
                                                        <hr>
                                                        <a href="{{ route('applicant.take-test') }}" class="btn btn-primary">
                                                            <i class="fas fa-book-reader me-2"></i>Continue Training
                                                        </a>
                                                    </div>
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
        color: black;
    }
    .form-group label {
        font-weight: 600;
        color: #333;
    }
    .form-control:read-only {
        background-color: #f8f9fa;
        border: 1px solid #ced4da;
    }
    /* Modal and Toast Styles */
    .toast {
        background: white;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }
    .modal-content {
        border: none;
        border-radius: 15px;
    }
    .modal-header {
        border-radius: 15px 15px 0 0;
    }
    .progress {
        border-radius: 10px;
        overflow: hidden;
    }
    .progress-bar {
        transition: width 0.6s ease;
        width: 0;
    }
    .progress {
        background-color: #e9ecef;
        height: 20px !important;
    }
</style>
@stop

@section('scripts')
<!-- Include jQuery first -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Then include Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Then include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize progress bar
    $('.progress-bar').each(function() {
        const progress = $(this).data('progress');
        $(this).css('width', progress + '%');
    });

    // Toggle edit mode
    let isEditMode = false;
    
    $('#editProfileBtn').click(function() {
        if (!isEditMode) {
            // Switch to edit mode
            $('.form-control').prop('readonly', false).css('background-color', '#fff');
            $(this).text('Save Changes').removeClass('btn-primary').addClass('btn-success');
            isEditMode = true;
        } else {
            // Save changes and switch back to view mode
            $('.form-control').prop('readonly', true).css('background-color', '#f8f9fa');
            $(this).text('Edit Profile').removeClass('btn-success').addClass('btn-primary');
            isEditMode = false;
            
            // Here you would typically submit the form via AJAX
            alert('Profile updated successfully!');
        }
    });

    // Certificate Generation Handler
    function generateCertificate(e) {
        e.preventDefault();
        const fullName = $('#certificateFullName').val().trim();
        
        if (!fullName) {
            alert('Please enter your full name for the certificate');
            return;
        }

        $.ajax({
            url: '{{ route("applicant.generate.certificate") }}',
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
                console.log('Certificate generation response:', response);
                if (response.success) {
                    // Show success message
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
            error: function(xhr, status, error) {
                console.error('Certificate generation error:', {xhr: xhr, status: status, error: error});
                Swal.fire('Error', 'There was an error generating your certificate. Please try again.', 'error');
            },
            complete: function() {
                $('#generateCertificate').prop('disabled', false).html('<i class="fas fa-certificate me-2"></i>Generate Certificate');
            }
        });
    }

    // Handle certificate generation button click
    document.getElementById('generateCertificate').addEventListener('click', function(e) {
        console.log('Generate certificate button clicked');
        generateCertificate(e);
    });

    // Handle form submission
    document.getElementById('certificateForm').addEventListener('submit', function(e) {
        console.log('Certificate form submitted');
        generateCertificate(e);
    });

    // Initialize tooltips if using Bootstrap 5
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Debug info
    console.log('Certificate form exists:', !!document.getElementById('certificateForm'));
    console.log('Generate button exists:', !!document.getElementById('generateCertificate'));
});
</script>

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
@stop