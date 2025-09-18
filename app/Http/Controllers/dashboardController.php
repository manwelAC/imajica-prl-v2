<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use Auth;
class dashboardController extends Controller
{
        public function dashboard(){
            
            $tbl_employee = count(DB::connection("intra_payroll")->table("tbl_employee")->where("is_active",1)->get());
            $department = count(DB::connection("intra_payroll")->table("tbl_employee")->select("department")->where("is_active",1)->groupBy('department')->get());
           
            $files = count(DB::connection("intra_payroll")->table("tbl_file")->get());
            $loans = count(DB::connection("intra_payroll")->table("tbl_loan_file")->where("is_done",0)->get());
            $branches = count(DB::connection("intra_payroll")->table("tbl_employee")->select("branch_id")->where("is_active",1)->groupBy('branch_id')->get());
            $leave_total = 0;
            $payroll_processing = 0;
            $payroll_done = 0;

            $logs = 0;


            if(Auth::user()->access["dashboard"]['user_type'] == "employee" )
            {
                $leave_count = DB::connection("intra_payroll")->table("tbl_leave_used")->where("emp_id",Auth::user()->company["linked_employee"]["id"])->where("leave_status", "APPROVED")->where("leave_year", date("Y"))->sum("leave_count");
                $leave_total = DB::connection("intra_payroll")->table("tbl_leave_credits")->where("emp_id",Auth::user()->company["linked_employee"]["id"])->where("year_given", date("Y"))->sum("leave_count");
                // dd($leave_total);
                $payroll_processing = count(DB::connection("intra_payroll")->table("tbl_payroll")->where("employee", "LIKE", "%|".Auth::user()->company["linked_employee"]["id"]."|%")->where("payroll_status", "!=", "CLOSED")->get());
                $payroll_done = count(DB::connection("intra_payroll")->table("tbl_payroll")->where("employee", "LIKE", "%|".Auth::user()->company["linked_employee"]["id"]."|%")->where("payroll_status", "CLOSED")->get());
                
                $logs = count(DB::connection("intra_payroll")->table("tbl_raw_logs")->where("biometric_id", Auth::user()->company["linked_employee"]["bio_id"])->where("logs", "LIKE", date("Y-m-d")."%")->get());
            }
            else{
                $leave_count = count(DB::connection("intra_payroll")->table("tbl_leave_used")->whereRaw("'".date("Y-m-d")."' BETWEEN leave_date_from and leave_date_to and leave_status = 'APPROVED'")->get() );
            }

            // Employees having birthday today
            $birthdays = DB::connection("intra_payroll")->table("tbl_employee")
                ->select('id','first_name','last_name','profile_picture','date_of_birth')
                ->whereNotNull('date_of_birth')
                ->whereRaw('MONTH(date_of_birth) = ? AND DAY(date_of_birth) = ?', [date('n'), date('j')])
                ->get();

            return view("dashboard.index")
                ->with("tbl_employee", $tbl_employee)
                ->with("department", $department)
                ->with("leave_count", $leave_count)
                ->with("leave_total", $leave_total)
                ->with("payroll_done", $payroll_done)
                ->with("payroll_processing", $payroll_processing)
                ->with("logs", $logs)
                ->with('birthdays', $birthdays)
                
                ->with("files", $files)
                ->with("loans", $loans)
                ->with("branches", $branches)
            ;

        }

        public function branch_per_emp(){
            $tbl_employee = DB::connection("intra_payroll")->table("tbl_employee")
            ->select("tbl_branch.branch as name", DB::raw("COUNT(tbl_employee.id) as y"))
            ->join("tbl_branch", "tbl_branch.id","=","branch_id")
            ->where("tbl_employee.is_active",1)
            ->groupBy("branch_id")
            ->get();

            return json_encode($tbl_employee);
        }

        public function count_mwe(){
            $tbl_employee = DB::connection("intra_payroll")->table("tbl_employee")
            ->select(DB::raw("IF(is_mwe = 1, 'MWE', 'NON-MWE') as name"), DB::raw("COUNT(tbl_employee.id) as y"))
            ->where("tbl_employee.is_active",1)
            ->groupBy("is_mwe")
            ->get();

            return json_encode($tbl_employee);
        }

        public function announcement()
        {
            return view('announcement.announcement');
        }

        public function staff_file_status(Request $request)
        {
            $emp_id = Auth::user()->company['linked_employee']['id'];

            $required = [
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

            // load lib_file_type mapping
            $types = DB::connection('intra_payroll')->table('lib_file_type')->get();
            $types = json_decode(json_encode($types), true);

            $result = [];
            foreach ($required as $label) {
                // find type id by name (case-insensitive)
                $found = null;
                foreach ($types as $t) {
                    if (strtolower($t['name']) == strtolower($label) || strtolower($t['name']) == strtolower(str_replace('1 ', '', $label))) {
                        $found = $t;
                        break;
                    }
                }

                $has = false;
                if ($found) {
                    $count = DB::connection('intra_payroll')->table('tbl_file')
                        ->where('emp_id', $emp_id)
                        ->where('id_type', $found['id'])
                        ->count();
                    $has = $count > 0;
                }

                $result[] = [
                    'label' => $label,
                    'has_file' => $has
                ];
            }

            return response()->json($result);
        }

}
