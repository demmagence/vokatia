<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DepartmentRequest;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        return view('admin.departments.index', [
            'departments' => Department::query()
                ->withCount(['competencies', 'studentProfiles'])
                ->withSum('competencies', 'target_hours')
                ->orderBy('code')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.departments.form', ['department' => new Department]);
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        Department::create($request->validated());

        return redirect()->route('admin.departments.index')->with('success', 'Jurusan berhasil ditambahkan.');
    }

    public function edit(Department $department): View
    {
        return view('admin.departments.form', ['department' => $department]);
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());

        return redirect()->route('admin.departments.index')->with('success', 'Jurusan berhasil diperbarui.');
    }

    /**
     * Jurusan yang masih memiliki siswa tidak boleh dihapus (integritas data).
     */
    public function destroy(Department $department): RedirectResponse
    {
        if ($department->studentProfiles()->exists()) {
            return back()->withErrors(['business' => 'Jurusan masih memiliki siswa sehingga tidak dapat dihapus.']);
        }

        $department->delete();

        return redirect()->route('admin.departments.index')->with('success', 'Jurusan berhasil dihapus.');
    }
}
