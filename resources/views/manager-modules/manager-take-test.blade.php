@extends('layouts.front-app')

@section('title')
    Take Test
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <!-- Stats Cards -->
            <div class="col-xl-12 col-sm-12 col-12 mb-4">
                <div class="row">
                    <div class="col-xl-4 col-sm-6 col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="dash-widget-header">
                                    <div class="dash-widget-icon bg-primary">
                                        <i class="fas fa-book"></i>
                                    </div>
                                    <div class="dash-widget-info">
                                        <h3>{{ $modules->count() }}</h3>
                                        <h6>Total Modules</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-sm-6 col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="dash-widget-header">
                                    <div class="dash-widget-icon bg-success">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="dash-widget-info">
                                        <h3>{{ $moduleResults->count() }}</h3>
                                        <h6>Completed Modules</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-sm-6 col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="dash-widget-header">
                                    <div class="dash-widget-icon bg-info">
                                        <i class="fas fa-percentage"></i>
                                    </div>
                                    <div class="dash-widget-info">
                                        <h3>{{ $modules->count() > 0 ? number_format(($moduleResults->count() / $modules->count()) * 100, 1) : 0 }}%</h3>
                                        <h6>Progress</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modules Card -->
            <div class="col-xl-12 col-sm-12 col-12 mb-4">
                <div class="row">
                    <div class="col-xl-12 col-sm-12 col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h2 class="card-titles">Take Test</h2>
                                <div>
                                    <a href="{{ route('manager.test_results') }}" class="btn btn-info me-2">View Quiz Results</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="test-container">
                                    <div class="module-grid" id="modulesGrid">
                                        @foreach($modules as $module)
                                        <div class="module-plot">
                                            <div class="module-content">
                                                <div class="thumbnail-container">
                                                    <img src="{{ url('storage/app/public/thumbnails/' . basename($module->thumb_path)) }}" alt="{{ $module->title }}">
                                                    <!-- Debug URL: {{ Storage::url($module->thumb_path) }} -->
                                                </div>
                                                <div class="module-info">
                                                    <h3>{{ $module->title }}</h3>
                                                    <p>{{ \Illuminate\Support\Str::limit($module->description, 100) }}</p>
                                                    <div class="module-status">
                                                        @php
                                                            $result = $moduleResults->where('module_id', $module->id)->first();
                                                        @endphp
                                                        
                                                        @if($result)
                                                            <span class="badge bg-success">Completed</span>
                                                            <small class="text-muted d-block">Score: {{ $result->correct_answers }}/{{ $result->total_questions }}</small>
                                                        @else
                                                            <span class="badge bg-warning">Not Taken</span>
                                                        @endif
                                                    </div>
                                                    <a href="{{ route('manager.start_module', $module->id) }}" class="start-btn">Start Module</a>
                                                </div>
                                            </div>
                                        </div>
                                        @endforeach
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

    /* Stats Cards Styles */
    .dash-widget-icon {
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        font-size: 24px;
        color: #fff;
    }

    .dash-widget-header {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .dash-widget-info h3 {
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 5px;
    }

    .dash-widget-info h6 {
        margin: 0;
        color: #6c757d;
    }

    .bg-primary { background-color: #2f47ba !important; }
    .bg-success { background-color: #28a745 !important; }
    .bg-info { background-color: #17a2b8 !important; }

    /* Module Grid Styles */
    .module-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        padding: 20px;
        background: #FFFFFF;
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

    .start-btn {
        display: inline-block;
        background: #2f47ba;
        color: white;
        padding: 8px 20px;
        border-radius: 5px;
        text-decoration: none;
        text-align: center;
        transition: background-color 0.3s ease;
        width: 100%;
    }

    .start-btn:hover {
        background: #1e3099;
        color: white;
        text-decoration: none;
    }

    .module-status {
        margin-bottom: 15px;
    }

    .badge {
        padding: 5px 10px;
        font-size: 0.85rem;
    }

    .text-muted {
        font-size: 0.85rem;
    }
</style>
@stop

@section('scripts')
<script>
$(document).ready(function() {
    // Add test-specific JavaScript here
});
</script>
@stop
