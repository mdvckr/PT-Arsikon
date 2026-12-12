<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('view users');

        $projects = Project::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'location']);

        $reservedKeys = ['all', 'multi-gudang', 'gudang-pusat'];
        $rawProjectFilter = $request->query('project', 'all');
        $projectFilter = is_string($rawProjectFilter) ? trim($rawProjectFilter) : 'all';

        $projectScopes = [
            'all'          => null,
            'multi-gudang' => fn ($q) => $q->whereHas('warehouses', null, '>=', 2),
            'gudang-pusat' => fn ($q) => $q->whereHas('warehouses', function ($w) {
                $w->where('warehouses.is_central', true)
                  ->orWhereIn('warehouses.type', ['central', 'main', 'pusat']);
            }),
        ];

        $tabs = [
            ['key' => 'all', 'label' => 'Semua Pengguna'],
            ['key' => 'multi-gudang', 'label' => 'Multi-Gudang'],
            ['key' => 'gudang-pusat', 'label' => 'Gudang Pusat'],
        ];

        $projectCodes = [];
        foreach ($projects as $project) {
            if (in_array($project->code, $reservedKeys, true) || in_array($project->code, $projectCodes, true)) {
                continue;
            }
            $projectCodes[] = $project->code;
            $projectScopes[$project->code] = fn ($q) => $q->whereHas(
                'warehouses.project',
                fn ($w) => $w->where('projects.code', $project->code)
            );
            $tabs[] = ['key' => $project->code, 'label' => $project->name];
        }

        if (!in_array($projectFilter, $reservedKeys, true) && !in_array($projectFilter, $projectCodes, true)) {
            $projectFilter = 'all';
        }

        $tabCounts = [];
        foreach ($tabs as $tab) {
            $countQuery = User::query();
            if ($projectScopes[$tab['key']] !== null) {
                $projectScopes[$tab['key']]($countQuery);
            }
            $tabCounts[$tab['key']] = $countQuery->count();
        }

        $query = User::with(['roles', 'warehouses.project']);

        if ($projectFilter !== 'all' && $projectScopes[$projectFilter] !== null) {
            $projectScopes[$projectFilter]($query);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('role')) {
            $query->role($request->role);
        }

        $users = $query->orderBy('created_at', 'asc')->orderBy('id', 'asc')->paginate(15)->withQueryString();
        $roles = $this->getOrderedRoles();

        return view('users.index', compact(
            'users',
            'roles',
            'projects',
            'tabs',
            'tabCounts',
            'projectFilter'
        ));
    }

    public function create()
    {
        $this->authorize('create users');
        $roles      = $this->getOrderedRoles();
        $warehouses = Warehouse::orderBy('name')->get();

        return view('users.create', compact('roles', 'warehouses'));
    }

    public function store(Request $request)
    {
        $this->authorize('create users');

        // Normalize roles input from array or single string
        if ($request->has('roles') && !$request->has('role')) {
            $roles = (array) $request->input('roles');
            $request->merge(['role' => $roles[0] ?? null]);
        }

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => 'required|email|unique:users,email',
            'password'        => ['required', 'confirmed', Password::defaults()],
            'role'            => 'nullable|exists:roles,name',
            'roles'           => 'nullable|array',
            'roles.*'         => 'exists:roles,name',
            'is_active'       => 'nullable|boolean',
            'warehouse_ids'   => 'nullable|array',
            'warehouse_ids.*' => 'exists:warehouses,id',
        ]);

        $user = User::create([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'password'  => Hash::make($validated['password']),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        $rolesToAssign = $request->input('roles', []);
        if (empty($rolesToAssign) && !empty($validated['role'])) {
            $rolesToAssign = [$validated['role']];
        }
        if (!empty($rolesToAssign)) {
            $user->syncRoles($rolesToAssign);
            SecurityLogger::logRoleOrPermissionChange($user, [
                'action' => 'user_created_with_roles',
                'assigned_roles' => $rolesToAssign,
            ], auth()->user());
        }

        if (!empty($validated['warehouse_ids'])) {
            $user->warehouses()->sync($validated['warehouse_ids']);
        }

        return redirect()->route('users.index')
            ->with('success', "Pengguna '{$user->name}' berhasil ditambahkan.");
    }

    public function show(User $user)
    {
        $this->authorize('view users');
        $user->load(['roles', 'warehouses']);

        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $this->authorize('edit users');
        $roles      = $this->getOrderedRoles();
        $warehouses = Warehouse::orderBy('name')->get();

        return view('users.edit', compact('user', 'roles', 'warehouses'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('edit users');

        // Normalize roles input from array or single string
        if ($request->has('roles') && !$request->has('role')) {
            $roles = (array) $request->input('roles');
            $request->merge(['role' => $roles[0] ?? null]);
        }

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => "required|email|unique:users,email,{$user->id}",
            'password'        => ['nullable', 'confirmed', Password::defaults()],
            'role'            => 'nullable|exists:roles,name',
            'roles'           => 'nullable|array',
            'roles.*'         => 'exists:roles,name',
            'is_active'       => 'nullable|boolean',
            'warehouse_ids'   => 'nullable|array',
            'warehouse_ids.*' => 'exists:warehouses,id',
        ]);

        $updateData = [
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $user->is_active,
        ];

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        $rolesToAssign = $request->input('roles', []);
        if (empty($rolesToAssign) && !empty($validated['role'])) {
            $rolesToAssign = [$validated['role']];
        }
        if (!empty($rolesToAssign)) {
            $user->syncRoles($rolesToAssign);
            SecurityLogger::logRoleOrPermissionChange($user, [
                'action' => 'user_updated_roles',
                'assigned_roles' => $rolesToAssign,
            ], auth()->user());
        }

        $user->warehouses()->sync($request->input('warehouse_ids', []));

        return redirect()->route('users.index')
            ->with('success', "Pengguna '{$user->name}' berhasil diperbarui.");
    }

    public function destroy(User $user)
    {
        $this->authorize('delete users');

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('users.index')
            ->with('success', "Pengguna '{$name}' berhasil dihapus.");
    }

    /**
     * Mengambil seluruh role terurut sesuai urutan kanonikal sistem.
     */
    protected function getOrderedRoles()
    {
        $order = [
            'Owner',
            'Admin Pusat',
            'Admin Logistik Pusat',
            'Admin Logistik Proyek',
            'Site Engineer',
            'Site Manager',
            'Project Manager',
            'Admin Pengadaan',
            'Admin Pengadaan Proyek',
        ];
        return Role::all()->sortBy(function ($r) use ($order) {
            $pos = array_search($r->name, $order, true);
            return $pos === false ? 999 : $pos;
        })->values();
    }
}
