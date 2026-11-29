<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InternshipStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InternshipRequest;
use App\Models\Company;
use App\Models\Internship;
use App\Models\User;
use App\Services\PlacementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InternshipController extends Controller
{
    public function __construct(private readonly PlacementService $placements) {}

    public function index(Request $request): View
    {
        $status = InternshipStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('search'));

        return view('admin.internships.index', [
            'internships' => Internship::query()
                ->with(['student:id,name', 'student.studentProfile:id,user_id,department_id,class_name',
                    'student.studentProfile.department:id,code', 'company:id,name', 'teacher:id,name', 'mentor:id,name'])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->when($search !== '', fn ($query) => $query->whereHas('student', fn ($q) => $q->where('name', 'like', "%{$search}%")))
                ->latest('start_date')
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Internship([
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->startOfMonth()->addMonths(3)->subDay(),
            'status' => InternshipStatus::Active,
        ]));
    }

    public function store(InternshipRequest $request): RedirectResponse
    {
        $this->placements->create($request->user(), $request->validated());

        return redirect()->route('admin.internships.index')->with('success', 'Penempatan PKL berhasil dibuat.');
    }

    public function edit(Internship $internship): View
    {
        return $this->form($internship);
    }

    public function update(InternshipRequest $request, Internship $internship): RedirectResponse
    {
        $this->placements->update($request->user(), $internship, $request->validated());

        return redirect()->route('admin.internships.index')->with('success', 'Penempatan PKL berhasil diperbarui.');
    }

    /**
     * Data pilihan form. Daftar mentor menyertakan company_id agar dropdown mentor
     * dapat difilter otomatis (Alpine.js) sesuai perusahaan yang dipilih.
     */
    private function form(Internship $internship): View
    {
        $people = User::query()
            ->whereIn('role', [UserRole::Student, UserRole::Teacher, UserRole::Mentor])
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'company_id'])
            ->groupBy(fn (User $user) => $user->role->value);

        return view('admin.internships.form', [
            'internship' => $internship,
            'students' => $people->get(UserRole::Student->value, collect()),
            'teachers' => $people->get(UserRole::Teacher->value, collect()),
            'mentors' => $people->get(UserRole::Mentor->value, collect()),
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
