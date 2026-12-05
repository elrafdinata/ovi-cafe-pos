<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Msg;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index()
    {
        return view('staff.index', [
            'staff' => User::where('role', 'EMPLOYEE')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('staff.form', [
            'user'        => new User(['is_active' => true, 'permissions' => Permissions::cashierDefault()]),
            'permissions' => Permissions::active(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null, true);

        User::create([
            'name'        => trim($data['name']),
            'email'       => strtolower(trim($data['email'])),
            'phone'       => $data['phone'] ?? null,
            'password'    => $data['password'],
            'role'        => 'EMPLOYEE',
            'permissions' => array_values($data['permissions'] ?? []),
            'is_active'   => true,
        ]);

        return redirect()->route('staff')->with('success', 'Karyawan ditambahkan.');
    }

    public function edit(User $user)
    {
        $this->ensureEmployee($user);

        return view('staff.form', [
            'user'        => $user,
            'permissions' => Permissions::active(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureEmployee($user);
        $data = $this->validated($request, $user->id, false);

        $fields = [
            'name'        => trim($data['name']),
            'email'       => strtolower(trim($data['email'])),
            'phone'       => $data['phone'] ?? null,
            'permissions' => array_values($data['permissions'] ?? []),
            'is_active'   => $request->boolean('is_active'),
        ];
        if (! empty($data['password'])) {
            $fields['password'] = $data['password'];
        }

        $user->update($fields);

        return redirect()->route('staff')->with('success', 'Data karyawan disimpan.');
    }

    public function toggle(User $user)
    {
        $this->ensureEmployee($user);
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan (tidak bisa masuk).');
    }

    // ------------------------------------------------------------------

    private function ensureEmployee(User $user): void
    {
        abort_unless($user->role === 'EMPLOYEE', 404);
    }

    private function validated(Request $request, ?int $ignoreId, bool $passwordRequired): array
    {
        $attributes = array_merge(Msg::attributes(), [
            'email'    => 'Email',
            'phone'    => 'Nomor HP',
            'password' => 'Password',
        ]);

        $messages = array_merge(Msg::messages(), [
            'email'     => 'Format :attribute tidak benar.',
            'min.string'=> ':attribute minimal :min karakter.',
        ]);

        return $request->validate([
            'name'          => ['required', 'string', 'max:80'],
            'email'         => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($ignoreId)],
            'phone'         => ['nullable', 'string', 'max:30'],
            'password'      => [$passwordRequired ? 'required' : 'nullable', 'string', 'min:8', 'max:100'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys(Permissions::active()))],
        ], $messages, $attributes);
    }
}
