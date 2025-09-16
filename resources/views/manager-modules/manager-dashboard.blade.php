@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">Manager Dashboard</div>
                <div class="card-body">
                    <div class="list-group">
                        <a href="{{ route('manager.take_test') }}" class="list-group-item list-group-item-action">
                            Take Tests
                        </a>
                        <a href="{{ route('manager.test_results') }}" class="list-group-item list-group-item-action">
                            View Test Results
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
