<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $users) {}

    public function index(Request $request): View
    {
        $role = UserRole::tryFrom((string) $request->query('role'));
        $search = trim((string) $request->query('search'));

        return view('admin.users.index', [
            'users' => User::query()
                ->with(['studentProfile:id,user_id,department_id,nis,class_name', 'studentProfile.department:id,code', 'company:id,name'])
                ->when($role, fn ($query) => $query->where('role', $role))
                ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")))
                ->orderBy('role')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'role' => $role,
            'search' => $search,
            'roleCounts' => User::query()->toBase()->groupBy('role')->selectRaw('role, COUNT(*) AS total')->pluck('total', 'role'),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new User(['role' => UserRole::tryFrom((string) $request->query('role')) ?? UserRole::Student]));
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->users->create($request->user(), $request->validated());

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        return $this->form($user->load('studentProfile'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($request->user(), $user, $request->validated());

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->users->delete($request->user(), $user);

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna berhasil dihapus.');
    }

    private function form(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'departments' => Department::query()->orderBy('code')->get(['id', 'code', 'name']),
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
