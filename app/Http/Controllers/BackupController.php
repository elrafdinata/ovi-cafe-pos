<?php

namespace App\Http\Controllers;

use App\Models\BackupRecord;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class BackupController extends Controller
{
    public function index()
    {
        return view('backup.index', [
            'records' => BackupRecord::with('user')->latest('id')->limit(30)->get(),
            // Tautan unduhan bertanda tangan, berlaku 10 menit, hanya dibuat di halaman ini (Owner).
            // Path-nya memuat "/reports/unduh/" sehingga APK membukanya di peramban HP yang bisa mengunduh.
            'fileUrl' => URL::temporarySignedRoute('backup.file', now()->addMinutes(10), ['u' => auth()->id()]),
        ]);
    }

    /** Cara lama (formulir POST, masih dipakai peramban komputer bila ada). */
    public function download(Request $request)
    {
        return $this->stream((int) $request->user()->id);
    }

    /** Unduhan lewat tautan bertanda tangan (tanpa sesi login; pemilik tautan harus Owner aktif). */
    public function file(Request $request)
    {
        $user = User::find((int) $request->query('u'));
        abort_unless($user && $user->is_active && $user->isOwner(), 403, 'Tautan unduhan tidak berlaku.');

        return $this->stream((int) $user->id);
    }

    /** Unduh seluruh database sebagai file .sql (tanpa memerlukan mysqldump). */
    private function stream(int $userId)
    {
        $name = 'ovi-backup-' . now()->format('Ymd-His') . '.sql';

        Audit::log('backup.downloaded', 'Unduh backup database ' . $name, null, ['user_id' => $userId]);

        return response()->streamDownload(function () use ($name, $userId) {
            $bytes = 0;
            $out   = function (string $s) use (&$bytes) {
                echo $s;
                $bytes += strlen($s);
            };

            $this->dump($out);

            BackupRecord::create(['user_id' => $userId, 'file_name' => $name, 'size_bytes' => $bytes]);
        }, $name, ['Content-Type' => 'application/sql']);
    }

    private function dump(callable $out): void
    {
        @set_time_limit(0);
        $pdo = DB::getPdo();

        $out("-- OVI CAFE POS backup " . now()->toDateTimeString() . "\n");
        $out("-- Database: " . DB::getDatabaseName() . "\n");
        $out("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

        $skip = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

        foreach (DB::select('SHOW TABLES') as $row) {
            $table = (string) array_values((array) $row)[0];
            if (in_array($table, $skip, true)) {
                continue;
            }

            $quoted = '`' . str_replace('`', '``', $table) . '`';
            $create = (array) DB::select('SHOW CREATE TABLE ' . $quoted)[0];
            $ddl    = (string) array_values($create)[1];

            $out("DROP TABLE IF EXISTS {$quoted};\n{$ddl};\n\n");

            $buffer = [];
            foreach (DB::table($table)->cursor() as $r) {
                $vals = [];
                foreach ((array) $r as $v) {
                    if ($v === null) {
                        $vals[] = 'NULL';
                    } elseif (is_int($v) || is_float($v)) {
                        $vals[] = (string) $v;
                    } else {
                        $vals[] = $pdo->quote((string) $v);
                    }
                }
                $buffer[] = '(' . implode(',', $vals) . ')';

                if (count($buffer) >= 200) {
                    $out("INSERT INTO {$quoted} VALUES\n" . implode(",\n", $buffer) . ";\n");
                    $buffer = [];
                }
            }
            if ($buffer) {
                $out("INSERT INTO {$quoted} VALUES\n" . implode(",\n", $buffer) . ";\n");
            }
            $out("\n");
        }

        $out("SET FOREIGN_KEY_CHECKS=1;\n");
    }
}
