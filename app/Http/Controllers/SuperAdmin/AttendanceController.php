<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Division;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * Display a listing of all attendances with filters.
     */
    public function index(Request $request): View
    {
        $query = Attendance::with(['user.employee.division', 'workLocation'])->orderByDesc('timestamps');

        if ($request->filled('date')) {
            $query->whereDate('timestamps', Carbon::parse($request->date));
        }

        if ($request->filled('division_id')) {
            $query->whereHas('user.employee', fn ($q) => $q->where('division_id', $request->division_id));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }

        $attendances = $query->paginate(15)->withQueryString();
        $divisions = Division::orderBy('name')->get();

        return view('superadmin.attendance.index', compact('attendances', 'divisions'));
    }
}
