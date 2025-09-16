<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Announcement;
use Auth;
use DB;
use Yajra\DataTables\DataTables;

class AnnouncementController extends Controller
{
    public function create_announcement()
    {
        return view('announcement.create-announcement');
    }

    public function getRoles()
    {
        // Only return Staff (id=2) and Applicant (id=8) for announcement targeting
        $roles = DB::connection("intra_payroll")->table("tbl_role_access")
            ->select('id', 'name')
            ->where('is_active', 1)
            ->whereIn('id', [2, 8])
            ->get()
            ->map(function($role) {
                return [
                    'id' => $role->id,
                    'text' => $role->name
                ];
            });

        return response()->json($roles);
    }

    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $announcement = DB::connection("intra_payroll")->table("announcements")->insert([
                'title' => $request->title,
                'content' => $request->content,
                'target_roles' => implode(',', $request->target_roles),
                'expires_at' => $request->expires_at,
                'created_by' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Announcement created successfully']);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function list(Request $request)
    {
        $query = DB::connection("intra_payroll")->table("announcements")
            ->select('announcements.*', 'users.name as created_by_name')
            ->leftJoin('users', 'announcements.created_by', '=', 'users.id')
            ->orderBy('created_at', 'desc');

        // If the front-end wants announcements only for the current user (e.g. the public announcement view),
        // filter by target_roles and by expiry date. Admin UI (create-announcement) will call this without the
        // filter and will therefore receive all announcements.
                if ($request->has('filter_for_user') && $request->filter_for_user) {
                        $roleId = Auth::id() ? Auth::user()->role_id : null;

                        $query->where(function($q) use ($roleId) {
                                // Show announcements that target this user's role OR announcements with no specific targets (null/empty/whitespace)
                                $q->whereNull('target_roles')
                                    ->orWhereRaw("TRIM(REPLACE(IFNULL(target_roles, ''), ' ', '')) = ''")
                                    // strip spaces before checking FIND_IN_SET to tolerate values like '1, 2'
                                    ->orWhereRaw("FIND_IN_SET(?, REPLACE(target_roles, ' ', ''))", [(string)$roleId]);
                        })
                        // Only show non-expired announcements
                        ->where(function($q) {
                                $q->whereNull('expires_at')
                                    ->orWhere('expires_at', '>=', now());
                        });
                }

        return DataTables::of($query)
            ->addColumn('target_roles', function($row) {
                if (empty($row->target_roles)) {
                    return 'All';
                }

                $ids = array_filter(explode(',', $row->target_roles));
                if (empty($ids)) return 'All';

                $roleNames = DB::connection("intra_payroll")->table("tbl_role_access")
                    ->whereIn('id', $ids)
                    ->pluck('name')
                    ->implode(', ');

                return $roleNames;
            })
            ->addColumn('actions', function($row) {
                return '<button class="btn btn-danger btn-sm delete-announcement" data-id="'.$row->id.'">Delete</button>';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    /**
     * Return a JSON array of announcements filtered for the current user (for inbox view).
     */
    public function userList(Request $request)
    {
        $roleId = Auth::id() ? Auth::user()->role_id : null;

        $announcements = DB::connection('intra_payroll')->table('announcements')
            ->select('announcements.*', 'users.name as created_by_name')
            ->leftJoin('users', 'announcements.created_by', '=', 'users.id')
            ->where(function($q) use ($roleId) {
                $q->whereNull('target_roles')
                  ->orWhereRaw("TRIM(REPLACE(IFNULL(target_roles, ''), ' ', '')) = ''")
                  ->orWhereRaw("FIND_IN_SET(?, REPLACE(target_roles, ' ', ''))", [(string)$roleId]);
            })
            ->where(function($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>=', now());
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($announcements);
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $deleted = DB::connection("intra_payroll")->table("announcements")
                ->where('id', $id)
                ->delete();

            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
