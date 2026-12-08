<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Employee directory (Member 2). Every employee is a User.
 * index/show: any logged-in user. edit/update/destroy: admins only (see routes/web.php).
 */
class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'integer'],
        ]);

        $employees = User::with('department') // eager load: no N+1 queries
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where(
                fn ($w) => $w->where('name', 'ilike', "%{$q}%")      // ilike = case-insensitive (PostgreSQL)
                    ->orWhere('job_title', 'ilike', "%{$q}%")
            ))
            ->when($filters['department'] ?? null, fn ($query, $d) => $query->where('department_id', $d))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'departments' => Department::orderBy('name')->get(),
            'q' => $filters['q'] ?? '',
            'selectedDepartment' => $filters['department'] ?? null,
        ]);
    }

    public function show(User $employee): View
    {
        $employee->load('department');

        return view('employees.show', ['employee' => $employee]);
    }

    public function edit(User $employee): View
    {
        return view('employees.edit', [
            'employee' => $employee,
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateEmployeeRequest $request, User $employee): RedirectResponse
    {
        $employee->update($request->validated());

        return redirect()->route('employees.show', $employee)
            ->with('status', 'Employee profile updated.');
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        if ($request->user()->is($employee)) {
            return back()->with('error', 'You cannot delete your own account here.');
        }

        $employee->delete();

        return redirect()->route('employees.index')
            ->with('status', "{$employee->name} was removed from the directory.");
    }
}
