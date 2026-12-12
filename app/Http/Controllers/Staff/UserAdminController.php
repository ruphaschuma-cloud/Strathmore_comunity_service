<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Notice;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserAdminController extends Controller
{
    private const ROLES = ['staff' => 'Staff', 'admin' => 'Admin', 'payment_reviewer' => 'Payment reviewer'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $users = User::with('roles')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->orderBy('name')->paginate(25)->withQueryString();
        return view('staff.users', ['users' => $users, 'q' => $q]);
    }

    public function create()
    {
        return view('staff.user_form', ['u' => null, 'roles' => self::ROLES]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'roles' => 'array', 'roles.*' => Rule::in(array_keys(self::ROLES)),
        ]);
        $u = DB::transaction(function () use ($d) {
            $u = User::create(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['password']]);
            $this->syncRoles($u, $d['roles'] ?? []);
            return $u;
        });
        AuditLog::record($request->user()->id, 'user.created', "user:{$u->id}");
        return redirect()->route('staff.users')->with('ok', 'User added.');
    }

    public function edit(User $user)
    {
        $user->load('roles');
        return view('staff.user_form', ['u' => $user, 'roles' => self::ROLES]);
    }

    public function update(Request $request, User $user)
    {
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'roles' => 'array', 'roles.*' => Rule::in(array_keys(self::ROLES)),
            'password' => 'nullable|string|min:8',
        ]);
        $roles = $d['roles'] ?? [];
        $user->load('roles');

        if ($user->isAdmin() && ! in_array('admin', $roles, true) && $this->adminCount() <= 1) {
            return back()->with('error', 'There must always be at least one admin.');
        }
        if ($user->id === $request->user()->id && ! in_array('admin', $roles, true)) {
            return back()->with('error', 'You cannot remove your own admin role. Ask another admin.');
        }

        DB::transaction(function () use ($user, $d, $roles) {
            $user->name = $d['name'];
            if (! empty($d['password'])) $user->password = $d['password'];
            $user->save();
            $this->syncRoles($user, $roles);
        });
        AuditLog::record($request->user()->id, 'user.updated', "user:{$user->id}", 'roles: '.implode(',', $roles ?: ['volunteer']));
        return redirect()->route('staff.users')->with('ok', 'User updated.');
    }

    public function suspend(Request $request, User $user)
    {
        $d = $request->validate(['reason' => 'required|string|max:300']);
        if ($user->id === $request->user()->id) return back()->with('error', 'You cannot suspend yourself.');
        $user->load('roles');
        if ($user->isAdmin() && $this->adminCount() <= 1) return back()->with('error', 'You cannot suspend the last admin.');

        $user->forceFill(['suspended' => true, 'suspension_reason' => $d['reason']])->save();
        AuditLog::record($request->user()->id, 'user.suspended', "user:{$user->id}", $d['reason']);
        Notice::send($user->id, 'Your account has been restricted by staff. Contact the Community Service office.');
        return back()->with('ok', 'Account suspended.');
    }

    public function restore(Request $request, User $user)
    {
        $user->forceFill(['suspended' => false, 'suspension_reason' => null])->save();
        AuditLog::record($request->user()->id, 'user.restored', "user:{$user->id}");
        Notice::send($user->id, 'Your account restriction has been lifted.');
        return back()->with('ok', 'Account restored.');
    }

    private function adminCount(): int
    {
        return UserRole::where('role', 'admin')->count();
    }

    /** Volunteer is always kept; only the privileged roles are toggled. */
    private function syncRoles(User $u, array $roles): void
    {
        $want = array_unique(array_merge(['volunteer'], $roles));
        UserRole::where('user_id', $u->id)->whereNotIn('role', $want)->delete();
        foreach ($want as $r) UserRole::firstOrCreate(['user_id' => $u->id, 'role' => $r]);
    }
}
