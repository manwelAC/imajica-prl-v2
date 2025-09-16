@extends('layouts.front-app')

@section('title')
    Manager Dashboard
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
                                <h2 class="card-titles">Welcome to Applicant Manager Dashboard</h2>
                            </div>
                            <div class="card-body">
                                <!-- Stats Cards Row -->
                                <div class="row mb-4">
                                    <div class="col-xl-3 col-sm-6 col-12">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="dash-widget-header">
                                                    <div class="dash-count">
                                                        <div class="dash-title">Total Applicants</div>
                                                        <div class="dash-counts">
                                                            <p>0</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Total Hired Card -->
                                    <div class="col-xl-3 col-sm-6 col-12">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="dash-widget-header">
                                                    <div class="dash-count">
                                                        <div class="dash-title">Total Hired</div>
                                                        <div class="dash-counts">
                                                            <p>0</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Open Positions Card -->
                                    <div class="col-xl-3 col-sm-6 col-12">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="dash-widget-header">
                                                    <div class="dash-count">
                                                        <div class="dash-title">Open Positions</div>
                                                        <div class="dash-counts">
                                                            <p>0</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Interview Scheduled Card -->
                                    <div class="col-xl-3 col-sm-6 col-12">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="dash-widget-header">
                                                    <div class="dash-count">
                                                        <div class="dash-title">Interviews</div>
                                                        <div class="dash-counts">
                                                            <p>0</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Hiring Ratio Graph Section -->
                                <div class="row mb-4">
                                    <div class="col-xl-12 col-sm-12 col-12">
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="card-titles text-dark">Hiring Ratio</h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="chart-container">
                                                    <canvas id="hiringRatioChart" height="300"></canvas>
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
    .activities-list {
        padding: 15px 0;
    }
    .activity {
        display: flex;
        margin-bottom: 20px;
        position: relative;
    }
    .activity:last-child {
        margin-bottom: 0;
    }
    .activity-icon {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background-color: #e9ecef;
        margin-right: 15px;
        flex-shrink: 0;
    }
    .activity-content {
        flex-grow: 1;
        position: relative;
        padding-bottom: 20px;
    }
    .activity-content:before {
        content: '';
        position: absolute;
        left: -23px;
        top: 0;
        bottom: 0;
        width: 2px;
        background-color: #e9ecef;
    }
    .activity:last-child .activity-content:before {
        display: none;
    }
    .timeline-content {
        position: relative;
        padding: 10px 15px;
        background-color: #f8f9fa;
        border-radius: 4px;
    }
    .timeline-content .name {
        font-weight: 600;
        color: #2f47ba;
    }
    .timeline-content .time {
        display: block;
        font-size: 12px;
        color: #6c757d;
        margin-top: 4px;
    }
    .chart-container {
        position: relative;
        height: 300px;
    }
</style>
@stop

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // Hiring Ratio Chart
    var ctx = document.getElementById('hiringRatioChart').getContext('2d');
    var hiringRatioChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                label: 'Hiring Ratio (%)',
                data: [15, 22, 18, 25, 30, 28, 35, 32, 40, 38, 42, 45],
                backgroundColor: '#2f47ba',
                borderColor: '#2f47ba',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 50,
                    ticks: {
                        callback: function(value) {
                            return value + '%';
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Hiring Ratio: ' + context.parsed.y + '%';
                        }
                    }
                }
            }
        }
    });
});
</script>
@stop