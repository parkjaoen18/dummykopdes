<?php

namespace App\Http\Controllers\Superadmin;

use App\Exceptions\KopdesException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('superadmin.users', ['users' => User::orderBy('name')->get(), 'roles' => User::ROLES]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'username' => 'required|string|alpha_dash|max:40|unique:users,username',
            'name' => 'required|string|max:100',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => 'required|string|min:8|max:100',
        ]);
        $u = User::create($d + ['status' => 'active']);
        AuditService::log('user.create', $u, null, ['username' => $u->username, 'role' => $u->role]);

        return $this->ok('Pengguna ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $d = $request->validate([
            'name' => 'required|string|max:100',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'status' => 'required|in:active,inactive',
        ]);
        $me = $this->user();
        // Superadmin tidak boleh mengubah role/status dirinya sendiri secara langsung.
        if ($user->id === $me->id && ($d['role'] !== $user->role || $d['status'] !== $user->status)) {
            throw new KopdesException('FORBIDDEN', 'Anda tidak dapat mengubah role atau status akun Anda sendiri.', [], 403);
        }
        $before = $user->only('name', 'role', 'status');
        $user->update($d);
        AuditService::log($before['role'] !== $d['role'] ? 'user.role_change' : 'user.update', $user, $before, $d);

        return $this->ok('Pengguna diperbarui.');
    }

    public function password(Request $request, User $user)
    {
        $d = $request->validate(['password' => 'required|string|min:8|max:100']);
        $user->update(['password' => $d['password']]);
        AuditService::log('user.password_reset', $user); // password TIDAK dicatat

        return $this->ok('Kata sandi direset.');
    }

    /** Set/ubah PIN Manager 6 digit. */
    public function pin(Request $request, User $user)
    {
        abort_unless(in_array($user->role, ['manager', 'superadmin'], true), 422, 'PIN hanya untuk Manager/Superadmin.');
        $d = $request->validate(['pin' => 'required|digits:6']);
        $user->update(['pin_hash' => Hash::make($d['pin']), 'pin_failed_attempts' => 0, 'pin_locked_until' => null]);
        AuditService::log('user.pin_set', $user); // PIN TIDAK dicatat

        return $this->ok('PIN otorisasi disimpan.');
    }
}
