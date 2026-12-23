@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Akun &amp; Audit · FR-01</div>
        <h1 class="page-title">Manajemen Pengguna &amp; Log Login</h1>
        <p class="page-sub">Kelola akun owner/florist dan pantau seluruh rekaman autentikasi pada tabel <code>logins</code>.</p>
    </div>
</div>

<div class="grid-main">
    <div class="stack">
        <div class="card">
            <div class="card-head">
                <div class="card-title">Daftar Pengguna</div>
                <span class="tag tag-sage">{{ $users->count() }} akun</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Login Terakhir</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td class="cell-strong">{{ $user->name }}</td>
                            <td class="cell-muted">{{ $user->email }}</td>
                            <td>
                                <span class="tag {{ $user->isOwner() ? 'tag-sage' : 'tag-amber' }}">{{ $user->roleLabel() }}</span>
                            </td>
                            <td class="cell-muted">{{ optional($user->logins()->latest('login_at')->first())->login_at?->format('d M Y H:i') ?? 'Belum pernah' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <div class="card-title">Riwayat Log Login</div>
                    <div class="card-desc">user_id · ip_address · user_agent · login_at</div>
                </div>
                <span class="tag tag-outline">{{ $logins->count() }} rekaman terbaru</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>IP Address</th>
                        <th>User Agent</th>
                        <th>Waktu Login</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($logins as $login)
                        <tr>
                            <td>
                                <div class="cell-strong">{{ $login->user?->name ?? '—' }}</div>
                                <div class="cell-muted">{{ $login->user?->email }}</div>
                            </td>
                            <td class="cell-muted">{{ $login->ip_address ?: '—' }}</td>
                            <td class="cell-muted" style="max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ \Illuminate\Support\Str::limit($login->user_agent ?: '—', 70) }}</td>
                            <td class="cell-muted">{{ $login->login_at->format('d M Y H:i:s') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty">Belum ada rekaman login.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">Buat Akun Baru</div>
            <span class="tag tag-sage">Owner Only</span>
        </div>
        <form method="POST" action="{{ route('users.store') }}" class="stack" style="gap:14px">
            @csrf
            <div class="field">
                <label class="label" for="name">Nama <span class="req">*</span></label>
                <input class="input" id="name" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="field">
                <label class="label" for="email">Email <span class="req">*</span></label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="field">
                <label class="label" for="password">Kata Sandi <span class="req">*</span></label>
                <input class="input" id="password" type="password" name="password" minlength="6" required>
                <span class="hint">Minimal 6 karakter (di-hash bcrypt).</span>
            </div>
            <div class="field">
                <label class="label" for="role">Peran <span class="req">*</span></label>
                <select class="select" id="role" name="role" required>
                    <option value="florist" @selected(old('role') === 'florist')>Florist / Perangkai</option>
                    <option value="owner" @selected(old('role') === 'owner')>Admin / Owner</option>
                </select>
            </div>
            <button class="btn btn-primary btn-block" type="submit"><x-icon name="users" :size="16" /> Simpan Akun</button>
        </form>
    </div>
</div>
@endsection
