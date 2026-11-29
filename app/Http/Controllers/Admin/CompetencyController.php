<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompetencyRequest;
use App\Models\Competency;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompetencyController extends Controller
{
    public function index(Request $request): View
    {
        $departmentId = $request->integer('department') ?: null;

        return view('admin.competencies.index', [
            'competencies' => Competency::query()
                ->with('department:id,code')
                ->withCount('journals')
                ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
                ->orderBy('code')
                ->paginate(15)
                ->withQueryString(),
            'departments' => Department::query()->orderBy('code')->get(['id', 'code', 'name']),
            'departmentId' => $departmentId,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Competency);
    }

    public function store(CompetencyRequest $request): RedirectResponse
    {
        Competency::create($request->validated());

        return redirect()->route('admin.competencies.index')->with('success', 'Capaian Pembelajaran berhasil ditambahkan.');
    }

    public function edit(Competency $competency): View
    {
        return $this->form($competency);
    }

    public function update(CompetencyRequest $request, Competency $competency): RedirectResponse
    {
        $competency->update($request->validated());

        return redirect()->route('admin.competencies.index')->with('success', 'Capaian Pembelajaran berhasil diperbarui.');
    }

    /**
     * CP yang sudah dipakai di jurnal tidak boleh dihapus agar riwayat progres siswa tetap utuh.
     */
    public function destroy(Competency $competency): RedirectResponse
    {
        if ($competency->journals()->exists()) {
            return back()->withErrors(['business' => 'CP ini sudah tercatat di jurnal siswa sehingga tidak dapat dihapus.']);
        }

        $competency->delete();

        return redirect()->route('admin.competencies.index')->with('success', 'Capaian Pembelajaran berhasil dihapus.');
    }

    private function form(Competency $competency): View
    {
        return view('admin.competencies.form', [
            'competency' => $competency,
            'departments' => Department::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }
}
