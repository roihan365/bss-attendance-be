<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * Display a listing of division attendances.
     */
    public function index(Request $request): View
    {
        $employee = $request->user()->employee;
        $division = $employee?->division;
        $divisionId = $employee?->division_id;

        $query = Attendance::with(['user.employee.division'])
            ->when($divisionId, fn ($q) => $q->whereHas('user.employee', fn ($sub) => $sub->where('division_id', $divisionId)))
            ->orderByDesc('timestamps');

        if ($request->filled('date')) {
            $query->whereDate('timestamps', Carbon::parse($request->date));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $attendances = $query->paginate(15)->withQueryString();

        return view('admin.attendance.index', compact('attendances', 'division'));
    }
}
