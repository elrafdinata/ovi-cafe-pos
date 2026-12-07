<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Msg;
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
            'min.string'       => ':attribute minimal :min karakter.',
        ]);

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], $messages, [
            'current_password' => 'Password lama',
            'password'         => 'Password baru',
        ]);

        $request->user()->update(['password' => $data['password']]);
        Audit::log('account.password', 'Ganti password akun sendiri', $request->user());

        return back()->with('success', 'Password berhasil diganti.');
    }
}
