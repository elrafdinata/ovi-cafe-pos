<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;

class SetPassword extends Command
{
    protected $signature = 'ovi:atur-password {email : Email akun yang passwordnya diganti}';

    protected $description = 'Ganti password akun (mis. Owner lupa password).';

    public function handle(): int
    {
        $user = User::where('email', strtolower(trim((string) $this->argument('email'))))->first();

        if (! $user) {
            $this->error('Akun dengan email itu tidak ditemukan.');

            return self::FAILURE;
        }

        $this->info('Akun: ' . $user->name . ' (' . ($user->isOwner() ? 'Owner' : 'Karyawan') . ')');

        $pw = (string) $this->secret('Password baru (minimal 8 karakter)');
        if (mb_strlen($pw) < 8) {
            $this->error('Password terlalu pendek. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        $again = (string) $this->secret('Ulangi password baru');
        if ($pw !== $again) {
            $this->error('Kedua password tidak sama. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        $user->update(['password' => $pw, 'is_active' => true]);

        AuditLog::create([
            'user_id'      => null,
            'action'       => 'account.password',
            'subject_type' => 'User',
            'subject_id'   => $user->id,
            'description'  => 'Password ' . $user->email . ' diganti lewat perintah terminal.',
        ]);

        $this->info('Password berhasil diganti. Akun juga diaktifkan.');

        return self::SUCCESS;
    }
}
