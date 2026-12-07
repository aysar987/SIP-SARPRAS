<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** F-01 Kelola akun (khusus Super Admin). */
class AccountManagementController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->input('role'), fn ($query, $role) => $query->where('role', $role))
            ->when($request->input('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($request->input('status') === 'locked', fn ($query) => $query->where('locked_until', '>', now()))
            ->when($request->input('q'), fn ($query, $term) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$term}%")
                ->orWhere('identifier', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.accounts.index', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'identifier' => ['required', 'string', 'max:30', 'unique:users,identifier'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'organization' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
        ]);
        $temporaryPassword = Str::password(16);
        $user = User::create($data + ['password' => $temporaryPassword, 'is_active' => true]);
        Notifier::log(null, $request->user(), 'account_created', "Akun {$user->identifier} dibuat.");

        return redirect()->route('admin.accounts.index')
            ->with('success', "Akun {$user->identifier} berhasil dibuat.")
            ->with('temporary_password', $temporaryPassword);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'identifier' => ['required', 'string', 'max:30', Rule::unique('users', 'identifier')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'organization' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
        ]);
        if ($request->user()->is($user) && $data['role'] !== User::SUPER_ADMIN) {
            return back()->with('error', 'Super Admin tidak dapat menurunkan role akunnya sendiri.');
        }
        $user->update($data);
        Notifier::log(null, $request->user(), 'account_updated', "Akun {$user->identifier} diperbarui.");

        return back()->with('success', 'Akun berhasil diperbarui.');
    }

    public function toggleActive(Request $request, User $user)
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $active = (bool) $data['is_active'];
        if (! $active && $request->user()->is($user)) {
            return back()->with('error', 'Super Admin tidak dapat menonaktifkan akunnya sendiri.');
        }

        $user->update(['is_active' => $active]);
        Notifier::log(null, $request->user(), $active ? 'account_activated' : 'account_deactivated', "Akun {$user->identifier} " . ($active ? 'diaktifkan.' : 'dinonaktifkan.'));

        return back()->with('success', 'Status akun berhasil diperbarui.');
    }

    public function unlock(Request $request, User $user)
    {
        $user->update(['failed_attempts' => 0, 'locked_until' => null]);
        Notifier::log(null, $request->user(), 'account_unlocked', "Kunci akun {$user->identifier} dibuka.");

        return back()->with('success', 'Akun berhasil dibuka kuncinya.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $temporaryPassword = Str::password(16);
        $user->update(['password' => $temporaryPassword]);
        Notifier::log(null, $request->user(), 'password_reset', "Kata sandi akun {$user->identifier} direset.");

        return back()->with('success', 'Kata sandi berhasil direset.')
            ->with('temporary_password', $temporaryPassword);
    }
}
