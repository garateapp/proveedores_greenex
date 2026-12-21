<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contratista;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->input('search');
        $roleFilter = $request->input('role');

        $users = User::query()
            ->with(['contratista:id,razon_social', 'roles'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter, function ($query, $role) {
                $query->whereHas('roles', function ($q) use ($role) {
                    $q->where('slug', $role);
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/users/index', [
            'users' => $users->through(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->map(fn ($role) => [
                    'value' => $role->slug,
                    'label' => $role->name,
                ])->values(),
                'contratista' => $user->contratista ? [
                    'id' => $user->contratista->id,
                    'razon_social' => $user->contratista->razon_social,
                ] : null,
                'email_verified_at' => $user->email_verified_at?->format('d/m/Y H:i'),
                'created_at' => $user->created_at->format('d/m/Y H:i'),
            ]),
            'filters' => [
                'search' => $search,
                'role' => $roleFilter,
            ],
            'roles' => Role::active()
                ->orderBy('name')
                ->get()
                ->map(fn ($role) => [
                    'value' => $role->slug,
                    'label' => $role->name,
                ]),
        ]);
    }

    public function create(): Response
    {
        $contratistas = Contratista::where('estado', 'activo')
            ->orderBy('razon_social')
            ->get()
            ->map(fn ($c) => [
                'value' => $c->id,
                'label' => $c->razon_social,
            ]);

        $roles = Role::active()
            ->orderBy('name')
            ->get()
            ->map(fn ($role) => [
                'value' => $role->slug,
                'label' => $role->name,
            ]);

        return Inertia::render('admin/users/create', [
            'contratistas' => $contratistas,
            'roles' => $roles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['string', Rule::in(Role::active()->pluck('slug')->toArray())],
            'contratista_id' => [
                'nullable',
                'exists:contratistas,id',
            ],
        ]);

        $roleIds = Role::whereIn('slug', $validated['role_ids'])->pluck('id');

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role_ids'][0],
            'contratista_id' => $validated['contratista_id'] ?? null,
        ]);

        $user->roles()->sync($roleIds);

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuario creado exitosamente.');
    }

    public function edit(User $user): Response
    {
        $contratistas = Contratista::where('estado', 'activo')
            ->orderBy('razon_social')
            ->get()
            ->map(fn ($c) => [
                'value' => $c->id,
                'label' => $c->razon_social,
            ]);

        $roles = Role::active()
            ->orderBy('name')
            ->get()
            ->map(fn ($role) => [
                'value' => $role->slug,
                'label' => $role->name,
            ]);

        return Inertia::render('admin/users/edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role_ids' => $user->roles->pluck('id')->map(fn ($id) => (string) $id),
                'contratista_id' => $user->contratista_id,
            ],
            'contratistas' => $contratistas,
            'roles' => $roles,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['string', Rule::in(Role::active()->pluck('slug')->toArray())],
            'contratista_id' => [
                'nullable',
                'exists:contratistas,id',
            ],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $roleIds = Role::whereIn('slug', $validated['role_ids'])->pluck('id');

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role_ids'][0],
            'contratista_id' => $validated['contratista_id'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);
        $user->roles()->sync($roleIds);

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuario actualizado exitosamente.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'No puede eliminar su propia cuenta.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuario eliminado exitosamente.');
    }
}
