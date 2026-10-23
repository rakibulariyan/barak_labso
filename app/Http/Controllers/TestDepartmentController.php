<?php

namespace App\Http\Controllers;

use App\Models\TestDepartment;
use Illuminate\Http\Request;

class TestDepartmentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('settings.view');

        $search = $request->input('search');
        $status = $request->input('status');

        $query = TestDepartment::query();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status === 'active');
        }

        $perPage = (int)$request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }

        $departments = $query->orderBy('name')->paginate($perPage)->withQueryString();

        return view('test_departments.index', compact('departments', 'search', 'status'));
    }

    public function store(Request $request)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'name' => 'required|string|max:255|unique:test_departments,name',
            'code' => 'required|string|max:20|unique:test_departments,code',
        ]);

        TestDepartment::create([
            'name' => $request->input('name'),
            'code' => strtoupper($request->input('code')),
            'is_active' => true,
        ]);

        return redirect()->route('test-departments.index')->with('success', 'Test Department created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $dept = TestDepartment::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:test_departments,name,' . $id,
            'code' => 'required|string|max:20|unique:test_departments,code,' . $id,
            'is_active' => 'required|boolean',
        ]);

        $dept->update([
            'name' => $request->input('name'),
            'code' => strtoupper($request->input('code')),
            'is_active' => $request->input('is_active'),
        ]);

        return redirect()->route('test-departments.index')->with('success', 'Test Department updated successfully.');
    }

    public function create()
    {
        $this->authorize('settings.edit');
        return redirect()->route('test-departments.index');
    }

    public function show($id)
    {
        $this->authorize('settings.view');
        $department = TestDepartment::findOrFail($id);
        return redirect()->route('test-departments.index');
    }

    public function edit($id)
    {
        $this->authorize('settings.edit');
        $department = TestDepartment::findOrFail($id);
        return redirect()->route('test-departments.index');
    }

    public function destroy($id)
    {
        $this->authorize('settings.edit');
        $dept = TestDepartment::withCount('tests')->findOrFail($id);
        
        if ($dept->tests_count > 0) {
            $dept->update(['is_active' => false]);
            return redirect()->route('test-departments.index')->with('success', "Test Department '{$dept->name}' is referenced by {$dept->tests_count} test(s) and has been deactivated.");
        }

        $deptName = $dept->name;
        $dept->delete();

        if (function_exists('activity')) {
            activity('settings')
                ->causedBy(auth()->user())
                ->log("Deleted unreferenced test department '{$deptName}'");
        }

        return redirect()->route('test-departments.index')->with('success', "Test Department '{$deptName}' deleted successfully.");
    }

    public function toggle($id)
    {
        $this->authorize('settings.edit');

        $dept = TestDepartment::findOrFail($id);
        $dept->is_active = !$dept->is_active;
        $dept->save();

        return redirect()->route('test-departments.index')->with('success', 'Test Department status updated successfully.');
    }
}
