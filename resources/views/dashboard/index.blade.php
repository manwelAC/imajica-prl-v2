@extends('layouts.front-app')
@section('title')
{{Auth::user()->access[Route::current()->action["as"]]["user_type"]}} - Dashboard
@stop
@section("styles")
<style>
	th{
		text-align: center;
	}
    .btn-check{
       display:none;
    }
    .dz-success-mark{
        display: none;
    }
    .dz-error-mark{
        display: none;
    }
    /* Larger check/X for staff documents */
    #staff_docs_cards .doc-status span{
        font-size: 1.6rem;
        font-weight: 700;
        line-height: 1;
    }
    /* Tighter spacing for Today's Birthdays card */
    #today-birthdays-col { margin-bottom: 0.5rem; }
    #today-birthdays-col .card { margin-bottom: 0; }
    #today-birthdays-col .card-body { padding: 0.8rem 1rem; }
    #today-birthdays-col h5 { margin-bottom: 0.5rem; font-weight:700; }
    /* Birthday list improvements */
    .birthday-list { padding: 0; margin: 0; list-style: none; }
    .birthday-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0.25rem; border-bottom: 1px solid rgba(0,0,0,0.04); }
    .birthday-item:last-child { border-bottom: none; }
    .birthday-avatar { width:42px; height:42px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#f1f5f9; color:#111827; font-weight:700; font-size:0.9rem; flex-shrink:0; }
    .birthday-body { flex:1; min-width:0; }
    .birthday-name { margin:0; font-size:0.95rem; font-weight:600; color:#111827; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .birthday-date { display:block; color:#6b7280; font-size:0.82rem; }
    .birthday-badge { background: #ffefc2; color:#92400e; padding: 2px 8px; border-radius: 999px; font-size:0.75rem; font-weight:600; }
    /* Smaller adjustments for card on small screens */
    @media (max-width: 575.98px){
        .birthday-avatar{width:36px;height:36px;font-size:0.85rem}
        .birthday-name{font-size:0.9rem}
    }
    /* Ensure birthdays card uses full column width for larger layouts */
    #today-birthdays-col .card { width: 100%; }
   
</style>
@stop
@section("content")
@if(preg_match("/R/i", Auth::user()->access[Route::current()->action["as"]]["access"])=="0")
                            
	{{Auth::user()->access[Route::current()->action["as"]]["access"]}}
	<div class="page-wrapper">
		<div class="content container-fluid">
			<div class="row">
				<div class="col-xl-12 col-sm-12 col-12 mb-4">
					<div class="row">
						<div class="col-xl-10 col-sm-8 col-12 ">
							<label >YOU HAVE NO PRIVILEDGE ON THIS PAGE </label>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
@else
<div class="page-wrapper" id="dashboard_page">
    <div class="content container-fluid">
        <div class="page-name 	mb-4">
            <h4 class="m-0">Dashboard</h4>
            <label> {{date('D, d M Y')}}</label>
            
            
        </div>
                <!-- Staff Documents Card (visible to staff users only - role_id == 2) -->
        @if(isset(Auth::user()->role_id) && Auth::user()->role_id == 2)
        <div class="row mt-3" id="staff_documents_row" style="display:none;">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5>Staff Documents</h5>
                        <div class="row" id="staff_docs_cards">
                            <!-- cards inserted by JS -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <div class="row mt-3">
            <div id="today-birthdays-col" class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5>Today's Birthdays</h5>
                        <span> </span>
                        @if(isset($birthdays) && count($birthdays) > 0)
                            <ul class="birthday-list mb-0">
                                @foreach($birthdays as $b)
                                    @php
                                        $initials = trim(($b->first_name ?? '') . ' ' . ($b->last_name ?? ''));
                                        $initials = collect(explode(' ', $initials))->map(function($p){ return strtoupper(substr($p,0,1)); })->slice(0,2)->join('');
                                    @endphp
                                    <li class="birthday-item">
                                        <div class="birthday-body">
                                            <p class="birthday-name">{{ $b->first_name }} {{ $b->last_name }}</p>
                                            <small class="birthday-date">{{ date('F j', strtotime($b->date_of_birth)) }}</small>
                                        </div>
                                        <div>
                                            <span class="birthday-badge">Today</span>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mb-0">No birthdays today.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-xl-9 col-sm-12 col-12" id="statistics_container">
                
                
                <div class="row mb-4">
                    <div class="col-xl-4 col-sm-12 col-12">
                    
                        <div class="card board1 fill1 ">
                            <div class="card-body">
                                <div class="card_widget_header">
                                    <label>Employees</label>
                                    <h4>{{$tbl_employee}}</h4>
                                </div>
                                <div class="card_widget_img">
                                    <img src="{{asset_with_env('assets/img/dash1.png')}}" alt="card-img" />
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-sm-12 col-12">
                        <div class="card board1 fill2 ">
                            <div class="card-body">
                                <div class="card_widget_header">
                                    <label>Departments</label>
                                    <h4>{{$department}}</h4>
                                </div>
                                <div class="card_widget_img">
                                    <img src="{{asset_with_env('assets/img/dash2.png')}}" alt="card-img" />
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-sm-12 col-12">
                        <div class="card board1 fill3 ">
                            <div class="card-body">
                                <div class="card_widget_header">
                                    <label>Leaves</label>
                                    <h4>{{$leave_count}}</h4>
                                </div>
                                <div class="card_widget_img">
                                    <img src="{{asset_with_env('assets/img/dash3.png')}}" alt="card-img" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
						<div class="row mb-4">
							<div class="col-xl-4 col-sm-12 col-12">
								<div class="card board1 fill1 ">
									<div class="card-body">
										<div class="card_widget_header">
											<label>Document Files</label>
											<h4>{{$files}}</h4>
										</div>
										<div class="card_widget_img">
											<img src="{{asset_with_env('assets/img/dash4.png')}}" alt="card-img" />
										</div>
									</div>
								</div>
							</div>
							<div class="col-xl-4 col-sm-12 col-12">
								<div class="card board1 fill2 ">
									<div class="card-body">
										<div class="card_widget_header">
											<label>Loans</label>
											<h4>{{$loans}}</h4>
										</div>
										<div class="card_widget_img">
											<img src="{{asset_with_env('assets/img/dash5.png')}}" alt="card-img" />
										</div>
									</div>
								</div>
							</div>
							<div class="col-xl-4 col-sm-12 col-12">
								<div class="card board1 fill3 ">
									<div class="card-body">
										<div class="card_widget_header">
											<label>Branches</label>
											<h4>{{$branches}}</h4>
										</div>
										<div class="card_widget_img">
											<img src="{{asset_with_env('assets/img/dash2.png')}}" alt="card-img" />
										</div>
									</div>
								</div>
							</div>
						</div>
            </div>
            <div class="col-xl-9 col-sm-12 col-12" id="emp_info_container">
                        
                        <div class="row">
                            <div class="col-xl-6 col-sm-12 col-12">
								<div class="card board1 fill1 ">
									<div class="card-body">
										<div class="card_widget_header">
											<label>Position</label>
											<h5 style="color:white;">{{Auth::user()->company["linked_employee"]["position"]}}</h5>
										</div>
										<div class="card_widget_img">
											<img src="{{asset_with_env('assets/img/dash6.png')}}" alt="card-img" />
										</div>
									</div>
								</div>
							</div>
                            <div class="col-xl-6 col-sm-12 col-12">
								<div class="card board1 fill2 ">
									<div class="card-body">
										<div class="card_widget_header">
											<label>Designation</label>
											<h5 style="color:white;">{{Auth::user()->company["linked_employee"]["designation"]}}</h5>
										</div>
										<div class="card_widget_img">
											<img src="{{asset_with_env('assets/img/dash4.png')}}" alt="card-img" />
										</div>
									</div>
								</div>
							</div>
                        </div>
							
                        <div class="row mt-2">
                            <div class="col-xl-6 col-sm-12 col-12">
								<div class="card board1 fill3 ">
									<div class="card-body">
										<div class="card_widget_header">
											<label>Department</label>
                                            <h5 style="color:white;">{{Auth::user()->company["linked_employee"]["department"]}}</h5>
											
										</div>
										<div class="card_widget_img">
											<img src="{{asset_with_env('assets/img/dash1.png')}}" alt="card-img" />
										</div>
									</div>
								</div>
							</div>
                            <div class="col-xl-6 col-sm-12 col-12">
								<div class="card board1 fill4 ">
									<div class="card-body">
										<div class="card_widget_header">
											<label>Branch</label>
											<h5 style="color:white;">{{Auth::user()->company["linked_employee"]["branch"]}}</h5>
										</div>
										<div class="card_widget_img">
											<img src="{{asset_with_env('assets/img/dash2.png')}}" alt="card-img" />
										</div>
									</div>
								</div>
							</div>
                        </div>
                   
                        <div class="row mt-2">
                            <div class="col-xl-6 col-sm-12 col-12">
								<div class="card board1 fill1 ">
									<div class="card-body">
										<div class="card_widget_header">
											<label>Leave Data</label>
											<h5 style="color:white;">{{$leave_count}} - Leave Used </h5>
                                            <h5 style="color:white;">{{$leave_total}} - Leave Credits</h5>
                                            
										</div>
										<div class="card_widget_img">
											<a href="{{route('leave_management')}}"> <img src="{{asset_with_env('assets/img/dash3.png')}}" alt="card-img" /> </a>
										</div>
									</div>
								</div>
							</div>
                            <div class="col-xl-6 col-sm-12 col-12">
								<div class="card board1 fill2 ">
									<div class="card-body">
										<div class="card_widget_header">
											<label>Processed Payroll</label>
											<h5 style="color:white;">{{$payroll_processing}} on process </h5>
                                            <h5 style="color:white;"> {{$payroll_done}} Proccesed </h5>
                                            
										</div>
										<div class="card_widget_img">
										   <a href="{{route('report_management')}}">	<img src="{{asset_with_env('assets/img/dash5.png')}}" alt="card-img" /> </a>
										</div>
									</div>
								</div>
							</div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-xl-12 col-sm-12 col-12">
								<div class="card fill4 ">
									<div class="card-body">
                                        <h4 class="text-center" id="logTitle">Today's Log</h4><br>
                                        <table class="table table-striped table-bordered table-hover" id="raw_logs_tbl">
                                            <thead>
                                                <tr>
                                                    <th>Log State</th>
                                                    <th style="width:40%;">Date Time (Log)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            </tbody>
                                        </table>
										<!-- <div class="card_widget_header">
											{{-- <label>Leave Data</label> --}}
                                            @if($logs > 0)
                                            <h4> Logged</h4>
                                            @else
                                            <h4>No Current Logs</h4>
                                            @endif
                                            
                                            
										</div>
										<div class="card_widget_img">
											<a href="{{route('timekeeping_management')}}"> <img width="100vw" src="{{asset_with_env('assets/img/profiles/timeIN.png')}}" alt="card-img" /> </a>
										</div> -->
									</div>
								</div>
							</div>
                        </div>
                   
            </div>
            <div class="col-xl-3 col-sm-12 col-12 d-flex">
                <div class="card flex-fill">
                    <div class="dashboard-profile">
                        <div class="dash-imgs text-center" style="background-color:transparent;">
                            <img src="{{ asset_with_env(str_replace('public/', '', Auth::user()->company['linked_employee']['profile_picture'])) }}" alt="profile" onerror="this.onerror=null;this.src='{{ asset_with_env(str_replace('public/', '', Auth::user()->company['logo_sub'])) }}'" />
                            @if(Auth::user()->company["linked_employee"]["id"] != "0")
                            
                            <label>Welcome {{Auth::user()->company["linked_employee"]["name"]}}</label>
                            <span>{{Auth::user()->company["linked_employee"]["position"]}}</span>
                            @else
                            
                            <label>Welcome Admin</label>
                            <span>Administrator</span>
                            @endif
                        </div>
                        <div class="dash-btns">
                            <a id="system_setting" class="btn btn-dashboard" href="{{route('system_management')}}"><i data-feather="settings"
                                    class="mr-1"></i>Settings</a>
                            <a class="btn btn-dashboard" href="{{route('log-out')}}"> <i data-feather="log-out"
                                    class="mr-1"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </div>


        <div class="row" id="graph_container">
            <div class="col-md-6 ">
                
                <div id="container"></div>
                
            </div>
             <div class="col-md-6">
                
                <div id="container_2"></div>
                
            </div> 
        </div>
        
    </div>
</div>
@endif
@stop
@section("scripts")
<script src="{{asset_with_env('plugins/highcharts/highcharts.js')}}"></script>
<script src="{{asset_with_env('plugins/highcharts/variable-pie.js')}}"></script>
<script src="{{asset_with_env('plugins/highcharts/exporting.js')}}"></script>
<script src="{{asset_with_env('plugins/highcharts/export-data.js')}}"></script>
<script src="{{asset_with_env('plugins/highcharts/accessibility.js')}}"></script>
    <script>
                function getRandomColor() {
                    // Generate random values for red, green, and blue channels
                    const red = Math.floor(Math.random() * 256);
                    const green = Math.floor(Math.random() * 256);
                    const blue = Math.floor(Math.random() * 256);
                    // Create the color string in hexadecimal format
                    const color = '#' + red.toString(16) + green.toString(16) + blue.toString(16);
                    return color;
                }
            $( document ).ready(function() {
                var emp_id = "{{Auth::user()->company['linked_employee']['id']}}";
                var today = new Date().toISOString().split('T')[0]; // Get today's date in 'YYYY-MM-DD' format
                $("#raw_logs_tbl").DataTable({
                    "bDestroy": true,
                    "autoWidth": false,
                    "searchHighlight": true,
                    "searching": true,
                    "processing": true,
                    "serverSide": true,
                    "orderMulti": true,
                    "order": [],
                    "pageLength": 10,
                    "ajax": {
                        "url": "{{ route('raw_logs_tbl') }}",
                        "dataType": "json",
                        "type": "POST",
                        "data":{
                            "_token": "{{ csrf_token() }}", 
                            "page": "{{Route::current()->action['as']}}",  
                            "emp_id": emp_id
                        },
                        "dataSrc": function (json) {
                            // Filter logs to only include today's logs
                            json.data = json.data.filter(function (log) {
                                return log.logs.startsWith(today); // Check if the log date starts with today's date
                            });
                            return json.data;
                        }
                    },
                    "columns":[
                        {'data': 'state'},
                        {'data': 'logs'}
                    ]
                });

                function getCurrentDay() {
                    const days = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
                    const today = new Date();
                    return days[today.getDay()];
                }

                document.getElementById("logTitle").innerText = `Today's Log (${getCurrentDay()})`;
                
                var user_type = "{{Auth::user()->access[Route::current()->action['as']]['user_type']}}";
                if(user_type == "employee"){
                    $("#system_setting").hide("fast");
                    $("#graph_container").hide("fast");
                    $("#statistics_container").hide("fast");
                    $("#emp_info_container").show("fast");
                }else{
                    
                    $("#emp_info_container").hide("fast");
                    $("#graph_container").show("fast");
                    $("#statistics_container").show("fast");
                    $("#system_setting").show("fast");
                }
                $.ajax({
                    url: "{{route('branch_per_emp')}}",
                    data: {
                     
                        _token : "{{csrf_token()}}", 
                    },
                        success: function (source) { 
                            var data_arr = [];
                            var color_arr = [];
                            $.each(source, function( index, value ) {
                                const newItem = {
                                    name: value.name,
                                    y: Number(value.y),
                                };
                                data_arr.push(newItem);
                                color_arr.push(getRandomColor());
                            });
                                    Highcharts.chart('container', {
                                    chart: {
                                        type: 'variablepie'
                                    },
                                    title: {
                                        text: 'Deployed Employee Per Branch',
                                        align: 'left'
                                    },
                                    tooltip: {
                                        headerFormat: '',
                                        pointFormat: '<span style="color:{point.color}">\u25CF</span> <b> {point.name}</b><br/>' +
                                            'Number of Employees: <b>{point.y}</b><br/>'
                                    },
                                    series: [{
                                        minPointSize: 10,
                                        innerSize: '80%',
                                        zMin: 0,
                                        name: 'countries',
                                        borderRadius: 5,
                                        data:data_arr ,
                                        colors: color_arr
                                    }]
                                    });
                            
                        },
                        dataType: 'json',
                        method: 'POST'
                    });
                    $.ajax({
                    url: "{{route('count_mwe')}}",
                    data: {
                     
                        _token : "{{csrf_token()}}", 
                    },
                        success: function (source) { 
                            var data_arr = [];
                            var color_arr = [];
                            $.each(source, function( index, value ) {
                                const newItem = {
                                    name: value.name,
                                    y: Number(value.y),
                                };
                                data_arr.push(newItem);
                                color_arr.push(getRandomColor());
                            });
                                    Highcharts.chart('container_2', {
                                        chart: {
                                        type: 'column'
                                    },
                                    title: {
                                        text: 'Minimum Wage Earners',
                                        align: 'left'
                                    },
                                    xAxis: {
                                        type: 'category',
                                        title: {
                                            text: 'Categories'
                                        }
                                    },
                                    yAxis: {
                                        title: {
                                            text: 'Values'
                                        }
                                    },
                                    tooltip: {
                                        headerFormat: '',
                                        pointFormat: '<span style="color:{point.color}">\u25CF</span> <b> {point.name}</b><br/>' +
                                            'Number of Employees: <b>{point.y}</b><br/>'
                                    },
                                    series: [{
                                        name: 'Number of Employees',
                                        colorByPoint: true, 
                                        data:data_arr,
                                        colors: color_arr 
                                    }]
                                    });
                            
                        },
                        dataType: 'json',
                        method: 'POST'
                    });
                    });

                    // Staff documents display logic (run after document ready)
                    (function(){
                        var role_id = {{ Auth::user()->role_id ?? 0 }};
                        if(role_id === 2){
                            var row = document.getElementById('staff_documents_row');
                            if(row) row.style.display = 'block';

                            var required = [
                                'Tax Identification Number',
                                'SSS Number',
                                'Pag-IBIG Number',
                                'PhilHealth Number',
                                'NBI Clearance',
                                'Police Clearance',
                                'Barangay Clearance',
                                'Physical exam / Medical',
                                'Drug test',
                                'Government Issued ID'
                            ];

                            function makeCard(item){
                                var col = document.createElement('div');
                                col.className = 'col-xl-3 col-md-4 col-sm-6 mb-2';

                                var card = document.createElement('div');
                                card.className = 'card';
                                card.style.minHeight = '70px';
                                card.style.display = 'flex';
                                card.style.alignItems = 'center';
                                card.style.justifyContent = 'space-between';
                                card.style.padding = '10px';

                                var label = document.createElement('div');
                                label.innerText = item.label;

                                var icon = document.createElement('div');
                                icon.className = 'doc-status';
                                icon.innerHTML = '<span class="text-danger">&times;</span>';

                                card.appendChild(label);
                                card.appendChild(icon);
                                col.appendChild(card);

                                return col;
                            }

                            var container = document.getElementById('staff_docs_cards');
                            container.innerHTML = '';
                            required.forEach(function(r){
                                var card = makeCard({label: r});
                                container.appendChild(card);
                            });

                            // fetch status
                            fetch("{{ route('staff_file_status') }}", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({})
                            }).then(function(res){return res.json();})
                            .then(function(json){
                                var cards = container.querySelectorAll('.card');
                                json.forEach(function(item, idx){
                                    var icon = cards[idx].querySelector('.doc-status');
                                    if(item.has_file){
                                        icon.innerHTML = '<span class="text-success">&#10003;</span>';
                                    } else {
                                        icon.innerHTML = '<span class="text-danger">&times;</span>';
                                    }
                                });
                            }).catch(function(err){
                                console.error(err);
                            });
                        }
                    })();
  
           
    </script>
@stop