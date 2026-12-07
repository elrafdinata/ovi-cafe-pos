<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $q      = trim((string) $request->query('q', ''));
        $group  = (string) $request->query('group', '');

        $groups = [
            'order'    => 'Pesanan',
            'product'  => 'Produk',
            'stock'    => 'Stok',
            'purchase' => 'Pembelian',
            'expense'  => 'Pengeluaran',
            'capital'  => 'Modal',
            'withdrawal' => 'Penarikan',
            'shift'    => 'Shift',
            'staff'    => 'Karyawan',
            'voucher'  => 'Voucher',
            'settings' => 'Pengaturan',
            'backup'   => 'Backup',
            'account'  => 'Akun',
        ];

        $logs = AuditLog::with('user')
            ->when($group !== '' && isset($groups[$group]), fn ($query) => $query->where('action', 'like', $group . '.%'))
            ->when($q !== '', fn ($query) => $query->where('description', 'like', "%{$q}%"))
            ->latest('id')
            ->simplePaginate(50)
            ->withQueryString();

        return view('audit.index', ['logs' => $logs, 'q' => $q, 'group' => $group, 'groups' => $groups]);
    }
}
