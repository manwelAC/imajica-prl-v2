@extends('layouts.front-app')

@section('title')
    Create Module
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-titles">Create Module</h2>
                    </div>
                    <div class="card-body">
                        <meta name="csrf-token" content="{{ csrf_token() }}" />
                        <form id="createModuleForm" enctype="multipart/form-data">
                            <!-- Module Details -->
                            <div class="module-section">
                                <h4 class="mb-4">Module Details</h4>
                                <div class="form-group mb-3">
                                    <label for="moduleCategory">Module Category</label>
                                    <select id="moduleCategory" name="category" class="form-control" required>
                                        <option value="">Select Category</option>
                                        <option value="applicant">Applicant</option>
                                        <option value="staff">Staff</option>
                                        <option value="manager">Manager</option>
                                    </select>
                                </div>
                                <div class="form-group mb-3">
                                    <label for="moduleTitle">Module Title</label>
                                    <input id="moduleTitle" name="title" class="form-control" required />
                                </div>
                                <div class="form-group mb-3">
                                    <label for="moduleDescription">Module Description</label>
                                    <textarea id="moduleDescription" name="description" class="form-control" rows="3"></textarea>
                                </div>
                                <div id="youtubeEmbedsContainer">
                                    <div class="form-group mb-3">
                                        <div class="video-entry">
                                            <label>Video Title</label>
                                            <input type="text" name="video_titles[]" class="form-control mb-2" required placeholder="Enter video title">
                                            
                                            <label>YouTube Embed Code</label>
                                            <div class="input-group">
                                                <textarea name="youtube_embeds[]" class="form-control" required 
                                                    placeholder="Paste the full iframe code here (e.g., <iframe width=&quot;560&quot; height=&quot;315&quot; src=&quot;https://www.youtube.com/embed/...&quot;></iframe>)" 
                                                    rows="3"
                                                    style="font-family: monospace; font-size: 0.9em;"></textarea>
                                                <button type="button" class="btn btn-danger remove-embed" style="display: none;">Remove</button>
                                            </div>
                                            <small class="form-text text-muted">
                                                <ol class="ps-3 mb-0">
                                                    <li>Go to YouTube video → Share → Embed</li>
                                                    <li>Copy the entire iframe code</li>
                                                    <li>Paste it here exactly as copied</li>
                                                </ol>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                </div>
                                <button type="button" id="addEmbedBtn" class="btn btn-secondary mb-3">
                                    Add Another Video
                                </button>
                                <div class="form-group mb-3">
                                    <label for="thumbnailFile">Upload Thumbnail</label>
                                    <input id="thumbnailFile" name="thumbnail" type="file" accept="image/*" class="form-control" required />
                                    <small class="form-text text-muted">Recommended size: 16:9 ratio</small>
                                </div>

                                <!-- Quiz Section -->
                                <div class="quiz-section mt-4">
                                    <h4 class="mb-4">Quiz Questions</h4>
                                    <div id="questionsContainer">
                                        <!-- Questions will be added here dynamically -->
                                    </div>
                                    <button type="button" id="addQuestionBtn" class="btn btn-secondary mt-3">
                                        Add Question
                                    </button>
                                </div>

                                <div class="mt-4">
                                    <button type="submit" id="createModuleBtn" class="btn btn-primary">
                                        Create Module
                                    </button>
                                </div>

                                <!-- Preview Modal -->
                                <div class="modal fade" id="previewModal" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Module Preview</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div id="previewContent"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Created Modules Section -->
        <div class="mt-4">
            <h2 class="mb-4">Created Modules</h2>
            <div class="module-grid" id="modulesGrid">
                @foreach($modules as $module)
                <div class="module-plot" data-module-id="{{ $module->id }}">
                    <div class="module-content">
                        <div class="thumbnail-container">
                            <img src="{{ url('storage/app/public/thumbnails/' . basename($module->thumb_path)) }}" alt="{{ $module->title }}">
                        </div>
                        <div class="module-info">
                            <h3>{{ $module->title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($module->description, 100) }}</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <a href="{{ route('modules.show', $module->id) }}" class="view-btn">View Module</a>
                                <button type="button" class="btn btn-danger delete-module" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#deleteModal" 
                                    data-module-id="{{ $module->id }}"
                                    data-module-title="{{ $module->title }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Module</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete "<span id="moduleToDelete"></span>"?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        This will permanently delete:
                        <ul class="mb-0">
                            <li>The module content and videos</li>
                            <li>All quiz questions</li>
                            <li>All user quiz results and progress</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="$('#deleteModal').modal('hide');">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDelete">Delete Module</button>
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
    .card-titles { color: white; }
    
    /* Video Accordion Styles */
    .accordion-button {
        background-color: #f8f9fa;
        color: #2f47ba;
        font-weight: 500;
    }
    .accordion-button:not(.collapsed) {
        background-color: #2f47ba;
        color: white;
    }
    .video-entry {
        border: 1px solid #dee2e6;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 10px;
    }
    .step { padding: 10px 0; }
    .question-card { border:1px solid #e3e3e3; padding:12px; margin-bottom:8px; border-radius:6px; }
    .progress { height: 20px; }
    .progress-bar { transition: width 0.3s ease; }
    #loadingModal .modal-content { background-color: rgba(255, 255, 255, 0.9); }
    #loadingModal .spinner-border { width: 3rem; height: 3rem; }
    
    /* Module Grid Styles */
    .module-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        padding: 20px;
        background: #fff;
    }

    .module-plot {
        background: #795548;
        border: 8px solid #5D4037;
        border-radius: 15px;
        padding: 15px;
        position: relative;
        min-height: 350px;
    }

    .module-plot::before {
        content: '';
        position: absolute;
        top: -8px;
        left: -8px;
        right: -8px;
        bottom: -8px;
        border: 2px solid #3E2723;
        border-radius: 15px;
        pointer-events: none;
    }

    .module-content {
        background: #fff;
        border-radius: 8px;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .thumbnail-container {
        width: 100%;
        height: 200px;
        overflow: hidden;
    }

    .thumbnail-container img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .module-info {
        padding: 15px;
        background: white;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }

    .module-info h3 {
        color: #2f3542;
        font-size: 1.2rem;
        margin-bottom: 10px;
    }

    .module-info p {
        color: #747d8c;
        font-size: 0.9rem;
        margin-bottom: 15px;
        flex-grow: 1;
    }

    .view-btn {
        display: inline-block;
        background: #2f47ba;
        color: white;
        padding: 8px 20px;
        border-radius: 5px;
        text-decoration: none;
        text-align: center;
        transition: background-color 0.3s ease;
    }

    .view-btn:hover {
        background: #1e3099;
        color: white;
        text-decoration: none;
    }
</style>
@stop

@section('scripts')
<script>
$(function(){
    // Delete Module Functionality
    let moduleToDeleteId = null;
    
    $(document).on('click', '.delete-module', function() {
        moduleToDeleteId = $(this).data('module-id');
        const moduleTitle = $(this).data('module-title');
        $('#moduleToDelete').text(moduleTitle);
        $('#deleteModal').modal('show');
        console.log('Delete button clicked for module:', {id: moduleToDeleteId, title: moduleTitle});
    });
    
    $('#confirmDelete').click(function() {
        if (!moduleToDeleteId) {
            console.error('No module ID found');
            return;
        }
        
        const token = $('meta[name="csrf-token"]').attr('content');
        if (!token) {
            console.error('CSRF token not found');
            return;
        }
        
        console.log('Attempting to delete module:', {
            moduleId: moduleToDeleteId,
            csrfToken: token ? 'Token present' : 'Token missing'
        });
        
        // Disable the button and show loading state
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Deleting...');
        
        $.ajax({
            url: '/modules/' + moduleToDeleteId,
            type: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    // Remove the module from the grid
                    $(`.module-plot[data-module-id="${moduleToDeleteId}"]`).fadeOut(400, function() {
                        $(this).remove();
                    });
                    
                    // Show success message
                    const alert = `
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            Module deleted successfully
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    `;
                    $('.content.container-fluid').prepend(alert);
                }
                $('#deleteModal').modal('hide');
            },
            error: function(xhr, status, error) {
                console.log('Delete error details:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    error: error
                });
                let errorMsg = 'An error occurred while deleting the module.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert(errorMsg);
            },
            complete: function() {
                $btn.prop('disabled', false).text('Delete Module');
            }
        });
    });
    let questionCount = 0;
    
    // Add YouTube Embed Button Click Handler
    $('#addEmbedBtn').click(function() {
        const embedHtml = `
            <div class="form-group mb-3">
                <div class="video-entry">
                    <label>Video Title</label>
                    <input type="text" name="video_titles[]" class="form-control mb-2" required placeholder="Enter video title">
                    
                    <label>YouTube Embed Code</label>
                    <div class="input-group">
                        <textarea name="youtube_embeds[]" class="form-control" required 
                            placeholder="Paste the full iframe code here (e.g., <iframe width=&quot;560&quot; height=&quot;315&quot; src=&quot;https://www.youtube.com/embed/...&quot;></iframe>)" 
                            rows="3"
                            style="font-family: monospace; font-size: 0.9em;"></textarea>
                        <button type="button" class="btn btn-danger remove-embed">Remove</button>
                    </div>
                    <small class="form-text text-muted">
                        <ol class="ps-3 mb-0">
                            <li>Go to YouTube video → Share → Embed</li>
                            <li>Copy the entire iframe code</li>
                            <li>Paste it here exactly as copied</li>
                        </ol>
                    </small>
                </div>
            </div>
        `;
        $('#youtubeEmbedsContainer').append(embedHtml);
        
        // Show all remove buttons when there's more than one embed
        if ($('#youtubeEmbedsContainer .form-group').length > 1) {
            $('.remove-embed').show();
        }
    });

    // Remove YouTube Embed Button Click Handler
    $(document).on('click', '.remove-embed', function() {
        $(this).closest('.form-group').remove();
        
        // Hide remove buttons if only one embed remains
        if ($('#youtubeEmbedsContainer .form-group').length === 1) {
            $('.remove-embed').hide();
        }
    });

    // Add Question Button Click Handler
    $('#addQuestionBtn').click(function() {
        const questionHtml = `
            <div class="question-card" data-question="${questionCount}">
                <div class="form-group mb-3">
                    <label>Question Type</label>
                    <select class="form-control" name="questions[${questionCount}][type]" required>
                        <option value="identification">Identification</option>
                        <option value="multiple_choice">Multiple Choice</option>
                    </select>
                </div>
                <div class="form-group mb-3">
                    <label>Question</label>
                    <input type="text" class="form-control" name="questions[${questionCount}][question]" required>
                </div>
                <div class="form-group mb-3 choices-container" style="display:none;">
                    <label>Choices</label>
                    <div class="choices">
                        <input type="text" class="form-control mb-2" name="questions[${questionCount}][choices][]" placeholder="Choice 1">
                        <input type="text" class="form-control mb-2" name="questions[${questionCount}][choices][]" placeholder="Choice 2">
                        <input type="text" class="form-control mb-2" name="questions[${questionCount}][choices][]" placeholder="Choice 3">
                        <input type="text" class="form-control mb-2" name="questions[${questionCount}][choices][]" placeholder="Choice 4">
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label>Answer</label>
                    <input type="text" class="form-control" name="questions[${questionCount}][answer]" required>
                </div>
                <button type="button" class="btn btn-danger btn-sm remove-question">Remove Question</button>
            </div>
        `;
        $('#questionsContainer').append(questionHtml);
        questionCount++;
    });

    // Remove Question Button Click Handler
    $(document).on('click', '.remove-question', function() {
        $(this).closest('.question-card').remove();
    });

    // Question Type Change Handler
    $(document).on('change', 'select[name$="[type]"]', function() {
        const choicesContainer = $(this).closest('.question-card').find('.choices-container');
        const choicesInputs = choicesContainer.find('input');
        
        if ($(this).val() === 'multiple_choice') {
            choicesContainer.show();
            choicesInputs.prop('required', true);
        } else {
            choicesContainer.hide();
            choicesInputs.prop('required', false);
        }
    });

    // Form Submit Handler
    $('#createModuleForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        // Debug form data
        console.log('Form data being sent:');
        for (let pair of formData.entries()) {
            console.log(pair[0] + ': ' + pair[1]);
        }
        
        // Show loading state
        $('#createModuleBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Creating...');
        
        $.ajax({
            url: '/modules',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    // Show success message in modal
                    const successHtml = `
                        <div class="text-center">
                            <i class="fas fa-check-circle text-success" style="font-size: 48px;"></i>
                            <h3 class="mt-3">Success!</h3>
                            <p class="mb-4">The Module is Successfully uploaded!</p>
                            <button type="button" class="btn btn-primary px-5" style="min-width: 200px;" id="successOkBtn" onclick="$('#previewModal').modal('hide'); window.location.reload();">OK</button>
                        </div>
                    `;
                    $('#previewContent').html(successHtml);
                    $('#previewModal').modal('show');
                    $(document).on('click', '#successOkBtn', function() {
                        $('#previewModal').modal('hide');
                    });
                    
                    // Add the new module to the grid
                    const moduleCard = `
                        <div class="module-plot" data-module-id="${response.id}">
                            <div class="module-content">
                                <div class="thumbnail-container">
                                    <img src="/storage/app/public/thumbnails/${response.thumb_path.split('/').pop()}" alt="${response.title}">
                                </div>
                                <div class="module-info">
                                    <h3>${response.title}</h3>
                                    <p>${response.description}</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <a href="/modules/${response.id}" class="view-btn">View Module</a>
                                        <button type="button" class="btn btn-danger delete-module" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deleteModal" 
                                            data-module-id="${response.id}"
                                            data-module-title="${response.title}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    $('#modulesGrid').prepend(moduleCard);
                }
            },
            error: function(xhr) {
                console.error('Module creation error:', xhr);
                var msg = 'An error occurred while creating the module. Please try again.';
                try {
                    var body = xhr.responseJSON || (xhr.responseText ? JSON.parse(xhr.responseText) : null);
                    if (body && body.message) {
                        msg = 'Error: ' + body.message;
                    } else {
                        msg += '\nStatus: ' + xhr.status + ' ' + (xhr.statusText || '');
                        if (xhr.responseText) msg += '\nResponse: ' + xhr.responseText.substr(0, 200);
                    }
                } catch (e) {
                    msg += '\n(Unable to parse server response)';
                }
                alert(msg);
            },
            complete: function() {
                $('#createModuleBtn').prop('disabled', false).text('Create Module');
            }
        });
    });
});
</script>
@stop
