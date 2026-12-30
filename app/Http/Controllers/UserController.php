<?php

namespace App\Http\Controllers;

use App\Models\Login;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /** Owner: mengelola akun pengguna & memantau log login (FR-01, role owner). */
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('users.index', [
            'users' => User::withMax('logins', 'login_at')
                ->withCasts(['logins_max_login_at' => 'datetime'])
                ->orderBy('role')
                ->orderBy('name')
                ->get(),
            'logins' => Login::with('user')->latest('login_at')->take(25)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['owner', 'florist'])],
        ]);

        User::create($data);

        return redirect()->route('users.index')->with('success', 'Akun pengguna berhasil dibuat.');
    }
}
