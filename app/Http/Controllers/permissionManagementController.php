<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Auth;
use DB;
use Yajra\DataTables\DataTables;
class permissionManagementController extends Controller
{
    public function permission_management(){
        $tbl_role = DB::connection("intra_payroll")->table("tbl_role_access")
            ->get();


        return view("permission.index")
            ->with("tbl_role_access", $tbl_role)
            ;


    }

    public function check_role_data(Request $request){
        $arr = array(
            "id" => "new",
            "name" => "",
            "is_active" => "0",
            "type" => "Admin"
        );

        $role = DB::connection("intra_payroll")->table("tbl_role_access")
            ->where("id", $request->role)
            ->first();
            if($role != null){
                $arr = array(
                    "id" => $role->id,
                    "name" => $role->name,
                    "is_active" => $role->is_active,
                    "type" => $role->type
                );


            }


        return json_encode($arr);
    }
    
    public function load_page_access(Request $request){

        $access_array = array(
            "1" => "CRUD",
            "2" => "U",
            "3" => "R",
            "4" =>  ""
        );

        $permi_arr = array();

        // Initialize all permissions with no access (0)
        $pages = DB::connection("intra_payroll")->table("lib_permission")->get();
        foreach($pages as $page) {
            $permi_arr[$page->id] = "0";
        }

        $role_data = DB::connection("intra_payroll")->table("tbl_role_access")
        ->where("id", $request->role)
        ->first();

        if($role_data != null){
            $explode = explode(";", $role_data->permission);
    
            foreach($explode as $perm){
                if(!empty($perm)) {
                    $page_acc = explode("|", $perm);
                    if(count($page_acc) == 2) {
                        $permi_arr[$page_acc[0]] = $page_acc[1];
                    }
                }
            }
        }

        // Get all pages regardless of role status
        $pages = DB::connection("intra_payroll")->table("lib_permission")->get();





        $page_permission = Auth::user()->access[$request->page]["access"];
        $data = collect($pages);

        return Datatables::of($data)
        ->addColumn('page', function($row){
            return $row->name;
          
            
        })
        ->addColumn('access', function($row) use ($page_permission, $request, $permi_arr){
            $btn = "";
            if(preg_match("/U/i", $page_permission)){
                if(Auth::user()->access[$request->page]["user_type"] != "employee"){
                    $selected_perm = array();
                    $selected_perm[0] = "";
                    $selected_perm[1] = "";
                    $selected_perm[2] = "";
                    $selected_perm[3] = "";
                    
                    $selected_perm[$permi_arr[$row->id]] = "selected";
                    
               

                    $btn .= "<select onchange='permission(".$row->id.")' id='permission_".$row->id."' class='form-control form-select' > ";
                        $btn .= "<option value='0' ".$selected_perm[0].">No Access </option>";
                        $btn .= "<option value='1' ".$selected_perm[1].">Create, Read, Update, Delete </option>";
                        $btn .= "<option value='2' ".$selected_perm[2].">Update Only </option>";
                        $btn .= "<option value='3' ".$selected_perm[3].">Read Only </option>";
                    $btn .= "</select>";

                }
                
              

                
            }
          
            return $btn;
        })
        ->rawColumns(['access'])
        ->make(true);

    }

    function submit_role_data(Request $request){
    
        DB::beginTransaction();

        try {
            $role_data = DB::connection("intra_payroll")->table("tbl_role_access")
            ->where("id", $request->submit_role)
            ->first();
                if($role_data != null){
                    DB::connection("intra_payroll")->table("tbl_role_access")
                        ->where("id", $request->submit_role)
                        ->update([
                            "name" => $request->role_name,
                            "type" => $request->role_type,
                            "is_active" => $request->role_is_active
                        ]);
                        DB::commit();
                        return json_encode("Success");
                }else{
                   $data =  DB::connection("intra_payroll")->table("tbl_role_access")
                        ->insertGetId([
                            "name" => $request->role_name,
                            "type" => $request->role_type,
                            "is_active" => $request->role_is_active,
                            "permission" => "1|0;2|0;3|0;4|0;5|0;6|0;7|0;8|0;9|0;10|0;11|0;12|0;13|0;14|0"
                        ]);

                        $arr = array(
                            "id" => $data,
                            "name" => $request->role_name,
                            "is_active" => $request->role_is_active,
                            "type" => $request->role_type
                        );
                        DB::commit();
                        return json_encode($arr);
                }           
        } catch (\Throwable $th) {
            DB::rollback();
            return json_encode($th->getMessage());
        }

      


    }




    function update_access_status(Request $request){
        DB::beginTransaction();
        try {
            // Get current role data
            $role_data = DB::connection("intra_payroll")->table("tbl_role_access")
                ->where("id", $request->role)
                ->first();
            
            if($role_data != null){
                // Parse existing permissions
                $explode = explode(";", $role_data->permission);
                $access = "";
                $updated = false;
                
                // Update specific permission
                foreach($explode as $perm){
                    if($access != ""){
                        $access .= ";";
                    }
                    
                    $page_acc = explode("|", $perm);
                    if(count($page_acc) == 2) {
                        if($page_acc[0] == $request->page){
                            $access .= $page_acc[0]."|".$request->access;
                            $updated = true;
                        }else{
                            $access .= $page_acc[0]."|".$page_acc[1];
                        }
                    }
                }
                
                // If permission wasn't found in existing string, add it
                if(!$updated) {
                    if($access != "") {
                        $access .= ";";
                    }
                    $access .= $request->page."|".$request->access;
                }
                
                // Update database
                $result = DB::connection("intra_payroll")->table("tbl_role_access")
                    ->where("id", $request->role)
                    ->update([
                        "permission" => $access
                    ]);

                // If update was successful
                if($result) {
                    // If the updated role matches the current user's role, refresh their session
                    if(auth()->check() && auth()->user()->role_id == $request->role) {
                        // Get the user's permissions from lib_permission table
                        $permissions = DB::connection("intra_payroll")->table("lib_permission")->get();
                        $newAccess = [];
                        
                        // For each permission, check if user has access based on role
                        foreach($permissions as $permission) {
                            $hasAccess = "0"; // Default no access
                            
                            // Parse the updated permission string
                            foreach($explode as $perm) {
                                if(!empty($perm)) {
                                    $page_acc = explode("|", $perm);
                                    if(count($page_acc) == 2 && $page_acc[0] == $permission->id) {
                                        $hasAccess = $page_acc[1];
                                        break;
                                    }
                                }
                            }
                            
                            // Build access array like the app expects
                            $newAccess[$permission->route] = [
                                "name" => $permission->name,
                                "route" => $permission->route,
                                "icon" => $permission->icon,
                                "access" => $hasAccess,
                                "user_type" => auth()->user()->type
                            ];
                        }
                        
                        // Update the session with the new access array
                        session()->put('access', $newAccess);
                        
                        // Force the user instance to be refreshed
                        auth()->user()->fresh();
                    }
                    
                    DB::commit();
                    return response()->json(['success' => true, 'message' => 'Permission updated successfully']);
                }
            }
            
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Failed to update permission']);
            
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
