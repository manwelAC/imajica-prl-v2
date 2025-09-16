@extends('layouts.front-app')

@section('title')
    Applicants Management
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-titles">Applicants Management</h2>
                    </div>
                    <div class="card-body">
                        <!-- Nav tabs -->
                        <ul class="nav nav-tabs mb-4" id="myTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="applicants-tab" data-bs-toggle="tab" data-bs-target="#applicants" type="button" role="tab" aria-controls="applicants" aria-selected="true">
                                    Applicants List
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="applicant-results-tab" data-bs-toggle="tab" data-bs-target="#applicant-results" type="button" role="tab" aria-controls="applicant-results" aria-selected="false">
                                    Applicant Test Results
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="staff-results-tab" data-bs-toggle="tab" data-bs-target="#staff-results" type="button" role="tab" aria-controls="staff-results" aria-selected="false">
                                    Staff Test Results
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="manager-results-tab" data-bs-toggle="tab" data-bs-target="#manager-results" type="button" role="tab" aria-controls="manager-results" aria-selected="false">
                                    Manager Test Results
                                </button>
                            </li>
                        </ul>

                        <!-- Tab content -->
                        <div class="tab-content">
                            <!-- Applicants List Tab -->
                            <div class="tab-pane fade show active" id="applicants" role="tabpanel" aria-labelledby="applicants-tab">
                                <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="applicants_table">
                                <thead>
                                    <tr>
                                        <th>Applicant ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Date Applied</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Applicants will be listed here -->
                                </tbody>
                            </table>
                        </div>
                            </div>

                            <!-- Applicant Test Results Tab -->
                            <div class="tab-pane fade" id="applicant-results" role="tabpanel" aria-labelledby="applicant-results-tab">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered" id="compiled-results-table">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Module</th>
                                                <th>Total Questions</th>
                                                <th>Correct Answers</th>
                                                <th>Percentage</th>
                                                <th>Status</th>
                                                <th>Hiring Status</th>
                                                <th>Date Taken</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                    </table>
                                </div>
                            </div>

                            <!-- Staff Test Results Tab -->
                            <div class="tab-pane fade" id="staff-results" role="tabpanel" aria-labelledby="staff-results-tab">
                                <div class="table-responsive w-100">
                                    <table class="table table-striped table-bordered w-100 display" id="staff_results_table">
                                        <thead>
                                            <tr>
                                                <th style="width: 25%">Name</th>
                                                <th style="width: 25%">Module</th>
                                                <th style="width: 10%">Score</th>
                                                <th style="width: 20%">Date Taken</th>
                                                <th style="width: 20%">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Manager Test Results Tab -->
                            <div class="tab-pane fade" id="manager-results" role="tabpanel" aria-labelledby="manager-results-tab">
                                <div class="table-responsive w-100">
                                    <table class="table table-striped table-bordered w-100 display" id="manager_results_table">
                                        <thead>
                                            <tr>
                                                <th style="width: 25%">Name</th>
                                                <th style="width: 25%">Module</th>
                                                <th style="width: 10%">Score</th>
                                                <th style="width: 20%">Date Taken</th>
                                                <th style="width: 20%">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Module Results Modal -->
<div class="modal fade" id="moduleResultsModal" tabindex="-1" aria-labelledby="moduleResultsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="moduleResultsModalLabel">Module Results</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered" id="module-details-table">
                        <thead>
                            <tr>
                                <th>Module</th>
                                <th>Questions</th>
                                <th>Correct</th>
                                <th>Percentage</th>
                                <th>Status</th>
                                <th>Date Taken</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
    .head-link-set {
        margin-bottom: 15px;
    }

    .nav-tabs .nav-link {
        color: #2f47ba;
    }

    .nav-tabs .nav-link.active {
        color: #fff;
        background-color: #2f47ba;
        border-color: #2f47ba;
    }

    .badge {
        padding: 0.5em 1em;
        color: white !important;
    }

    .table thead th {
        background-color: #f8f9fa;
        border-bottom: 2px solid #dee2e6;
    }

    .table tbody tr:hover {
        background-color: rgba(47, 71, 186, 0.05);
    }

    .dataTables_wrapper .dataTables_processing {
        background: rgba(255, 255, 255, 0.9);
        height: 60px;
    }

    .table td {
        vertical-align: middle;
    }

    .table-responsive {
        margin: 0;
        padding: 0;
    }

    .dataTables_wrapper {
        width: 100%;
    }

    .display {
        width: 100% !important;
        margin: 0 !important;
    }

    .table {
        margin-bottom: 0;
    }
</style>
@stop

@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    // Common DataTable configuration
    const commonConfig = {
        processing: true,
        serverSide: true,
        responsive: false,
        pageLength: 25,
        language: {
            processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>'
        },
        drawCallback: function() {
            $(this).find('tbody tr').addClass('align-middle');
        }
    };

    var tables = {
        compiled_results: $('#compiled-results-table').DataTable({
            ...commonConfig,
            ajax: {
                url: "{{ route('applicant.test-results.data') }}",
                type: "POST",
                data: { _token: "{{ csrf_token() }}" },
                error: function (xhr, error, thrown) {
                    console.error('DataTables error:', error);
                    console.error('Server response:', xhr.responseText);
                    toastr.error('Error loading data: ' + error);
                }
            },
            initComplete: function(settings, json) {
                console.log('DataTable data:', json);
            },
            columns: [
                { data: 'name', name: 'users.name' },
                { data: 'module_name', name: 'modules.title' },
                { data: 'total_questions', name: 'total_questions' },
                { data: 'total_correct_answers', name: 'total_correct_answers' },
                { 
                    data: 'total_percentage', 
                    name: 'total_percentage',
                    render: function(data) {
                        return data ? parseFloat(data).toFixed(2) + '%' : '0.00%';
                    }
                },
                { 
                    data: 'status', 
                    name: 'status',
                    render: function(data) {
                        if (!data) return '<span class="badge bg-secondary">Not Available</span>';
                        return data === 'Passed' 
                            ? '<span class="badge bg-success">Passed</span>' 
                            : '<span class="badge bg-danger">Failed</span>';
                    }
                },
                { 
                    data: 'hiring_status', 
                    name: 'hiring_status',
                    render: function(data) {
                        if (!data) return '<span class="badge bg-secondary">Not Set</span>';
                        if (data === 'Pending') {
                            return '<span class="badge bg-warning">Pending</span>';
                        } else if (data === 'Hired') {
                            return '<span class="badge bg-success">Hired</span>';
                        } else if (data === 'Rejected') {
                            return '<span class="badge bg-danger">Rejected</span>';
                        }
                        return '<span class="badge bg-secondary">Unknown</span>';
                    }
                },
                { 
                    data: 'created_at',
                    name: 'created_at',
                    render: function(data) {
                        return moment(data).format('MMM DD, YYYY');
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: function(data) {
                        let actions = '<div class="btn-group">';
                        actions += '<button type="button" class="btn btn-info btn-sm view-result" data-id="' + data.id + '"><i class="fas fa-eye"></i> View</button>';
                        if (data.hiring_status === 'Pending') {
                            actions += '<button type="button" class="btn btn-success btn-sm hire-applicant" data-id="' + data.id + '"><i class="fas fa-check"></i> Hire</button>';
                        }
                        actions += '</div>';
                        return actions;
                    }
                }
            ],
            order: [[7, 'desc']] // Order by date taken descending
        }),
        
        applicants: $('#applicants_table').DataTable({
            ...commonConfig,
            ajax: {
                url: "{{ route('applicants_list') }}",
                type: "POST",
                data: { _token: "{{ csrf_token() }}" }
            },
            columns: [
                { data: 'role_id' },
                { data: 'name' },
                { data: 'email' },
                { 
                    data: 'date_applied',
                    render: function(data) {
                        return moment(data).format('MMM DD, YYYY');
                    }
                },
                { data: 'actions', orderable: false, searchable: false }
            ],
            order: [[3, 'desc']],
            pageLength: 25
        }),

        applicant_results: $('#applicant_results_table').DataTable({
            ...commonConfig,
            ajax: {
                url: "{{ route('applicant_manager.applicant_test_results') }}",
                type: "POST",
                data: { _token: "{{ csrf_token() }}" },
                dataSrc: function(json) {
                    return json.data || [];
                }
            },
            columns: [
                { 
                    data: 'name',
                    defaultContent: '-'
                },
                { 
                    data: 'module_title',
                    defaultContent: '-'
                },
                { 
                    data: 'score',
                    render: function(data) {
                        return data !== null ? data + '%' : '-';
                    }
                },
                { 
                    data: 'date_taken',
                    render: function(data) {
                        return data ? moment(data).format('MMM DD, YYYY') : '-';
                    }
                },
                { 
                    data: 'score',
                    render: function(data) {
                        if (data === null) return '<span class="badge bg-secondary">No Score</span>';
                        return parseFloat(data) >= 80 ? 
                            '<span class="badge bg-success">Passed</span>' : 
                            '<span class="badge bg-danger">Failed</span>';
                    }
                }
            ],
            order: [[3, 'desc']],
            columnDefs: [
                {
                    targets: '_all',
                    defaultContent: '-'
                }
            ]
        }),

        staff_results: $('#staff_results_table').DataTable({
            ...commonConfig,
            ajax: {
                url: "{{ route('applicant_manager.staff_test_results') }}",
                type: "POST",
                data: { 
                    _token: "{{ csrf_token() }}"
                },
                dataSrc: function(json) {
                    return json.data || [];
                }
            },
            columns: [
                { 
                    data: 'name',
                    defaultContent: '-'
                },
                { 
                    data: 'module_title',
                    defaultContent: '-'
                },
                { 
                    data: 'score',
                    defaultContent: '-'
                },
                { 
                    data: 'date_taken',
                    render: function(data) {
                        return data ? moment(data).format('MMM DD, YYYY') : '-';
                    }
                },
                { 
                    data: 'status',
                    render: function(data) {
                        if (data === null) return '<span class="badge bg-secondary">No Score</span>';
                        return parseFloat(data) >= 75 ? 
                            '<span class="badge bg-success">Passed</span>' : 
                            '<span class="badge bg-danger">Failed</span>';
                    }
                }
            ],
            order: [[3, 'desc']], // Order by date taken descending
            order: [[3, 'desc']],
            columnDefs: [
                {
                    targets: '_all',
                    defaultContent: '-'
                }
            ]
        }),

        manager_results: $('#manager_results_table').DataTable({
            ...commonConfig,
            ajax: {
                url: "{{ route('applicant_manager.manager_test_results') }}",
                type: "POST",
                data: { 
                    _token: "{{ csrf_token() }}"
                },
                dataSrc: function(json) {
                    return json.data || [];
                }
            },
            columns: [
                { 
                    data: 'name',
                    defaultContent: '-'
                },
                { 
                    data: 'module_title',
                    defaultContent: '-'
                },
                { 
                    data: 'score',
                    defaultContent: '-'
                },
                { 
                    data: 'date_taken',
                    render: function(data) {
                        return data ? moment(data).format('MMM DD, YYYY') : '-';
                    }
                },
                { 
                    data: 'status',
                    render: function(data) {
                        if (data === null) return '<span class="badge bg-secondary">No Score</span>';
                        return parseFloat(data) >= 75 ? 
                            '<span class="badge bg-success">Passed</span>' : 
                            '<span class="badge bg-danger">Failed</span>';
                    }
                }
            ],
            order: [[3, 'desc']], // Order by date taken descending
            order: [[3, 'desc']],
            columnDefs: [
                {
                    targets: '_all',
                    defaultContent: '-'
                }
            ]
        })
    };

    // Handle hire button click
    $(document).on('click', '.hire-applicant', function() {
        var id = $(this).data('id');
        updateHiringStatus(id, 'Hired');
    });


    function updateHiringStatus(id, status) {
        $.ajax({
            url: "{{ route('applicant.test-results.update-status') }}",
            type: 'POST',
            data: {
                id: id,
                status: status,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    tables.compiled_results.ajax.reload();
                    toastr.success(response.message || 'Status updated successfully');
                    
                    // If the applicant was hired, reload the page after a brief delay
                    if (status === 'Hired') {
                        setTimeout(function() {
                            window.location.reload();
                        }, 2000);
                    }
                } else {
                    toastr.error(response.error || 'Error updating status');
                }
            },
            error: function(xhr) {
                toastr.error('Error updating status');
            }
        });
    }

    // Handle view result button click
    $(document).on('click', '.view-result', function() {
        var id = $(this).data('id');
        // Clear previous results
        $('#module-details-table tbody').empty();
        
        $.ajax({
            url: "{{ route('applicant.test-results.details') }}",
            type: "POST",
            data: {
                id: id,
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                if (response.success && response.data) {
                    response.data.forEach(function(result) {
                        // Convert percentage to number and handle null/undefined
                        const percentage = parseFloat(result.percentage) || 0;
                        var row = `<tr>
                            <td>${result.module_name || '-'}</td>
                            <td>${result.total_questions || 0}</td>
                            <td>${result.correct_answers || 0}</td>
                            <td>${percentage.toFixed(2)}%</td>
                            <td><span class="badge ${percentage >= 80 ? 'bg-success' : 'bg-danger'}">${percentage >= 80 ? 'Passed' : 'Failed'}</span></td>
                            <td>${result.date_taken ? moment(result.date_taken).format('MMM DD, YYYY') : '-'}</td>
                        </tr>`;
                        $('#module-details-table tbody').append(row);
                    });
                    $('#moduleResultsModal').modal('show');
                } else {
                    toastr.error('Error loading module details');
                }
            },
            error: function(xhr) {
                toastr.error('Error loading module details');
            }
        });
    });

    // Handle tab changes
    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        var targetId = $(e.target).attr('data-bs-target').replace('#', '');
        if (tables[targetId.replace('-', '_')]) {
            tables[targetId.replace('-', '_')].columns.adjust();
            tables[targetId.replace('-', '_')].ajax.reload();
        }
    });

    $(document).on('click', '.delete-applicant', function() {
        var id = $(this).data('id');
        if(confirm('Are you sure you want to delete this applicant?')) {
            $.ajax({
                url: "/applicant/" + id,
                method: "DELETE",
                data: { _token: "{{ csrf_token() }}" },
                success: function(response) {
                    tables.applicants.ajax.reload();
                    alert('Applicant deleted successfully');
                }
            });
        }
    });
});
</script>

@stop