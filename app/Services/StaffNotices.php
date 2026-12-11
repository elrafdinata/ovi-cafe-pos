<?php

namespace App\Services;

use App\Models\BackupRecord;
use App\Models\CashShift;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\User;
use App\Support\BusinessDay;
use Illuminate\Support\Facades\Hash;

/**
 * Daftar pemberitahuan untuk staf (lonceng di bilah atas + halaman Pemberitahuan).
 * Tiap item: icon, level (urgent|info), title, text, url, cta.
 * Hanya level "urgent" yang dihitung di lencana lonceng.
 */
class StaffNotices
{
    public static function for(User $user): array
    {
        $items = [];

        if ($user->can_do('orders.view')) {
            $pending = Order::where('status', 'PENDING')->count();
            if ($pending > 0) {
                $items[] = ['icon' => 'bell', 'level' => 'urgent', 'title' => 'Pesanan online menunggu',
                    'text' => $pending . ' pesanan belum dikonfirmasi.', 'url' => route('orders'), 'cta' => 'Lihat pesanan'];
            }
        }

        if ($user->can_do('inventory.view')) {
            $low = Ingredient::where('is_active', true)->where('min_stock', '>', 0)->whereColumn('stock', '<=', 'min_stock')->count();
            if ($low > 0) {
                $items[] = ['icon' => 'alert', 'level' => 'urgent', 'title' => 'Stok menipis',
                    'text' => $low . ' bahan stoknya sudah di batas minimum.', 'url' => route('inventory'), 'cta' => 'Lihat stok'];
            }
        }

        if ($user->can_do('cash_shift.open')) {
            $shift = CashShift::where('status', 'OPEN')->latest('id')->first();
            if ($shift && $shift->opened_at->lt(BusinessDay::currentStart())) {
                // Langkah 8r: shift dibuka sebelum hari operasional yang sedang berjalan dimulai.
                $items[] = ['icon' => 'alert', 'level' => 'urgent', 'title' => 'Shift kemarin belum ditutup',
                    'text' => 'Dibuka ' . $shift->opened_at->format('d/m H:i') . ', sudah lewat batas hari (' . BusinessDay::startLabel() . '). Tutup shift agar kas laci cocok.',
                    'url' => route('shifts'), 'cta' => 'Tutup shift'];
            } else {
                $items[] = $shift
                    ? ['icon' => 'cash', 'level' => 'info', 'title' => 'Shift sedang terbuka',
                        'text' => 'Dibuka sejak ' . $shift->opened_at->format('d/m H:i') . '.', 'url' => route('shifts'), 'cta' => 'Kas & shift']
                    : ['icon' => 'cash', 'level' => 'info', 'title' => 'Belum ada shift terbuka',
                        'text' => 'Buka shift dulu sebelum mencatat transaksi di kasir.', 'url' => route('shifts'), 'cta' => 'Buka shift'];
            }
        }

        if ($user->isOwner()) {
            $last = BackupRecord::latest('id')->first();
            if (! $last || $last->created_at->lt(now()->subDays(7))) {
                $items[] = ['icon' => 'save', 'level' => 'urgent', 'title' => 'Backup data',
                    'text' => $last ? 'Backup terakhir ' . $last->created_at->diffForHumans() . '.' : 'Belum pernah backup database.',
                    'url' => route('backup'), 'cta' => 'Backup sekarang'];
            }
        }

        // Hash::check berat; hasilnya disimpan di sesi selama password tidak berubah.
        $key = 'weakpw_' . substr(md5($user->password), 0, 12);
        if (! session()->has($key)) {
            session([$key => Hash::check('Owner123!', $user->password) || Hash::check('Kasir123!', $user->password)]);
        }
        if (session($key)) {
            $items[] = ['icon' => 'lock', 'level' => 'urgent', 'title' => 'Password masih bawaan',
                'text' => 'Segera ganti password Anda demi keamanan.', 'url' => route('account'), 'cta' => 'Ganti password'];
        }

        return $items;
    }

    public static function urgentCount(array $items): int
    {
        return count(array_filter($items, fn ($i) => $i['level'] === 'urgent'));
    }
}
