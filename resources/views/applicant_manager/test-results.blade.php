@extends('layouts.manager')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Applicant Test Results</h3>
                </div>
                <div class="card-body">
                    <table id="test-results-table" class="table table-bordered table-striped">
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
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function() {
    var table = $('#test-results-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('applicant.test-results.data') }}",
        columns: [
            {data: 'name', name: 'users.name'},
            {data: 'module_name', name: 'roles.name'},
            {data: 'total_questions', name: 'total_questions'},
            {data: 'total_correct_answers', name: 'total_correct_answers'},
            {data: 'total_percentage', name: 'total_percentage'},
            {data: 'status', name: 'status'},
            {data: 'hiring_status', name: 'hiring_status'},
            {data: 'created_at', name: 'created_at'},
            {data: 'actions', name: 'actions', orderable: false, searchable: false}
        ]
    });

    // Handle hire button click
    $(document).on('click', '.hire-applicant', function() {
        var id = $(this).data('id');
        updateHiringStatus(id, 'Hired');
    });

    // Handle reject button click
    $(document).on('click', '.reject-applicant', function() {
        var id = $(this).data('id');
        updateHiringStatus(id, 'Rejected');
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
                    table.ajax.reload();
                    toastr.success('Status updated successfully');
                } else {
                    toastr.error('Error updating status');
                }
            },
            error: function(xhr) {
                toastr.error('Error updating status');
            }
        });
    }
});
</script>
@endpush
@endsection
