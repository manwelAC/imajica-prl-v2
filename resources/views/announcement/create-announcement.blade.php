@extends('layouts.front-app')

@section('title')
    Create Announcement
@stop

@section('content')
@if(Auth::user()->role_id == 1)
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-titles">Create New Announcement</h2>
                    </div>
                    <div class="card-body">
                        <form id="announcementForm">
                            @csrf
                            <div class="form-group mb-3">
                                <label for="title">Announcement Title</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            <div class="form-group mb-3">
                                <label for="content">Announcement Content</label>
                                <textarea class="form-control" id="content" name="content" rows="5" required></textarea>
                            </div>
                            <div class="form-group mb-3">
                                <label for="target_roles">Target Roles</label>
                                <select class="form-control select2" id="target_roles" name="target_roles[]" multiple required>
                                    <!-- This will be populated via AJAX -->
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <label for="expires_at">Expiry Date (Optional)</label>
                                <input type="date" class="form-control" id="expires_at" name="expires_at">
                            </div>
                            <button type="submit" class="btn btn-primary">Create Announcement</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-xl-12 col-sm-12 col-12">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-titles">Current Announcements</h2>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="announcements_table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Content</th>
                                        <th>Target Roles</th>
                                        <th>Created At</th>
                                        <th>Expires At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Announcements will be listed here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12">
                <div class="alert alert-danger">
                    You do not have permission to access this page.
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@stop

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .card-header {
        background-color: #2f47ba;
    }
    .card-titles {
        color: white;
    }
    .head-link-set {
        margin-bottom: 15px;
    }
    .select2-container {
        width: 100% !important;
    }
    .select2-selection--multiple {
        min-height: 38px !important;
    }
</style>
@stop

@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2
    $('#target_roles').select2({
        placeholder: 'Select roles',
        ajax: {
            url: '{{ route("get_roles") }}',
            dataType: 'json',
            delay: 250,
            processResults: function (data) {
                return {
                    results: data
                };
            },
            cache: true
        }
    });

    // Initialize DataTable
    var table = $('#announcements_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('announcements.list') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}"
            }
        },
        columns: [
            { data: 'title' },
            { data: 'content' },
            { data: 'target_roles' },
            { 
                data: 'created_at',
                render: function(data) {
                    return moment(data).format('MMM DD, YYYY');
                }
            },
            { 
                data: 'expires_at',
                render: function(data) {
                    return data ? moment(data).format('MMM DD, YYYY') : 'Never';
                }
            },
            { data: 'actions', orderable: false, searchable: false }
        ],
        order: [[3, 'desc']], // Order by created_at by default
        pageLength: 10
    });

    // Handle form submission
    $('#announcementForm').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: "{{ route('announcements.store') }}",
            method: "POST",
            data: $(this).serialize(),
            success: function(response) {
                if(response.success) {
                    alert('Announcement created successfully');
                    $('#announcementForm')[0].reset();
                    $('#target_roles').val(null).trigger('change');
                    table.ajax.reload();
                } else {
                    alert('Error creating announcement: ' + response.message);
                }
            },
            error: function(xhr) {
                alert('Error creating announcement');
            }
        });
    });

    // Delete Announcement
    $(document).on('click', '.delete-announcement', function() {
        var id = $(this).data('id');
        if(confirm('Are you sure you want to delete this announcement?')) {
            $.ajax({
                url: "/announcements/" + id,
                method: "DELETE",
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    if(response.success) {
                        table.ajax.reload();
                        alert('Announcement deleted successfully');
                    } else {
                        alert('Error deleting announcement: ' + response.message);
                    }
                }
            });
        }
    });
});
</script>
@stop
