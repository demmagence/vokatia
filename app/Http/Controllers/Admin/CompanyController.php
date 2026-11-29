<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompanyRequest;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        return view('admin.companies.index', [
            'companies' => Company::query()
                ->withCount(['internships as active_internships_count' => fn ($query) => $query->active(), 'mentors'])
                ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")))
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.companies.form', ['company' => new Company([
            'latitude' => -6.8206,
            'longitude' => 107.1425,
            'radius_meters' => 100,
            'work_start_time' => '08:00',
            'work_end_time' => '16:00',
            'late_tolerance_minutes' => 15,
        ])]);
    }

    public function store(CompanyRequest $request): RedirectResponse
    {
        Company::create($request->validated());

        return redirect()->route('admin.companies.index')->with('success', 'Perusahaan mitra berhasil ditambahkan.');
    }

    public function edit(Company $company): View
    {
        return view('admin.companies.form', ['company' => $company]);
    }

    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $company->update($request->validated());

        return redirect()->route('admin.companies.index')->with('success', 'Data perusahaan berhasil diperbarui.');
    }

    /**
     * Perusahaan yang pernah menjadi tempat PKL tidak boleh dihapus (riwayat presensi bergantung padanya).
     */
    public function destroy(Company $company): RedirectResponse
    {
        if ($company->internships()->exists()) {
            return back()->withErrors(['business' => 'Perusahaan memiliki riwayat penempatan PKL sehingga tidak dapat dihapus.']);
        }

        $company->delete();

        return redirect()->route('admin.companies.index')->with('success', 'Perusahaan berhasil dihapus.');
    }
}
