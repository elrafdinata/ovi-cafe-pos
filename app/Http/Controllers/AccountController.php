<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Msg;
use App\Support\PasswordRules;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function edit()
    {
        return view('account.edit');
    }

    public function update(Request $request)
    {
        $messages = array_merge(Msg::messages(), [
            'current_password' => 'Password lama salah.',
            'confirmed'        => 'Konfirmasi password baru tidak sama.',
            'different'        => 'Password baru harus berbeda dari password lama.',
            'min.string'       => ':attribute minimal :min karakter.',
        ]);

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'max:100', 'confirmed', 'different:current_password', PasswordRules::rule()],
        ], $messages, [
            'current_password' => 'Password lama',
            'password'         => 'Password baru',
        ]);

        $request->user()->update(['password' => $data['password']]);
        Audit::log('account.password', 'Ganti password akun sendiri', $request->user());
        session()->forget('must_change_password');

        return back()->with('success', 'Password berhasil diganti.');
    }

    /** Ganti email login (perlu password saat ini). */
    public function updateEmail(Request $request)
    {
        $data = $request->validate([
            'email'            => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($request->user()->id)],
            'current_password' => ['required', 'current_password'],
        ], array_merge(Msg::messages(), [
            'email.required'   => 'Email wajib diisi.',
            'email.email'      => 'Format email tidak benar.',
            'email.unique'     => 'Email itu sudah dipakai akun lain.',
            'current_password' => 'Password salah.',
        ]));

        $old = $request->user()->email;
        $request->user()->update(['email' => strtolower(trim($data['email']))]);
        Audit::log('account.email', 'Ganti email akun ' . $old . ' menjadi ' . strtolower(trim($data['email'])), $request->user());

        return back()->with('success', 'Email berhasil diganti. Gunakan email baru untuk masuk.');
    }
}
