<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /**
     * Membuat pesanan dari kasir. Semua harga dihitung ulang di server.
     * @throws OrderException
     */
    public function createFromPos(array $data, User $user): Order
    {
        return DB::transaction(function () use ($data, $user) {
            $lines    = $this->buildLines($data['items']);
            $subtotal = (int) array_sum(array_column($lines, 'line_total'));
            $voucherId   = null;
            $voucherCode = null;
            if (! empty($data['voucher_code'])) {
                if ((int) ($data['discount']['value'] ?? 0) > 0) {
                    throw new OrderException('Pilih salah satu: voucher atau diskon manual.');
                }
                $v           = app(VoucherService::class)->consume($data['voucher_code'], $subtotal);
                $discount    = $v['discount'];
                $voucherId   = $v['voucher']->id;
                $voucherCode = $v['voucher']->code;
            } else {
                $discount = $this->discountAmount($data['discount'] ?? [], $subtotal, $user);
            }

            $totals = PriceCalculator::totals(
                $subtotal,
                $discount,
                (float) Setting::get('service_percent', 0),
                (float) Setting::get('tax_percent', 0)
            );

            $serviceType = $data['service_type'];
            $tableId     = null;

            if ($serviceType === 'DINE_IN' && ! empty($data['dining_table_id'])) {
                $table = DiningTable::where('id', $data['dining_table_id'])->where('is_active', true)->first();
                if (! $table) {
                    throw new OrderException('Meja yang dipilih tidak tersedia.');
                }
                $tableId = $table->id;
            }

            if ($serviceType === 'DELIVERY' && trim((string) ($data['delivery_address'] ?? '')) === '') {
                throw new OrderException('Alamat pengantaran wajib diisi.');
            }

            $pay    = $data['payment'];
            $method = $pay['method'];
            $paid   = $method !== 'LATER';

            $received = 0;
            $change   = 0;
            if ($method === 'CASH') {
                $received = (int) ($pay['received'] ?? 0);
                if ($received < $totals['total']) {
                    throw new OrderException('Uang yang diterima kurang dari total.');
                }
                $change = $received - $totals['total'];
            } elseif ($paid) {
                $received = $totals['total'];
            }

            $order = Order::create([
                'uuid'             => (string) Str::uuid(),
                'order_number'     => $this->nextOrderNumber(),
                'source'           => 'POS_APP',
                'service_type'     => $serviceType,
                'dining_table_id'  => $tableId,
                'customer_name'    => $data['customer_name'] ?? null,
                'customer_phone'   => $data['customer_phone'] ?? null,
                'delivery_address' => $serviceType === 'DELIVERY' ? ($data['delivery_address'] ?? null) : null,
                'status'           => 'CONFIRMED',
                'payment_status'   => $paid ? 'PAID' : 'UNPAID',
                'subtotal'         => $totals['subtotal'],
                'discount'         => $totals['discount'],
                'tax'              => $totals['tax'],
                'service_charge'   => $totals['service_charge'],
                'total'            => $totals['total'],
                'notes'            => $data['notes'] ?? null,
                'voucher_id'       => $voucherId,
                'voucher_code'     => $voucherCode,
                'created_by'       => $user->id,
                'confirmed_at'     => now(),
            ]);

            $this->saveItems($order, $lines, 1, true);

            // Pesanan kasir langsung CONFIRMED → stok bahan berkurang sesuai resep
            app(StockService::class)->consumeForOrder($order);

            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'from_status' => null,
                'to_status'   => 'CONFIRMED',
                'reason'      => 'Pesanan dibuat dari kasir',
                'user_id'     => $user->id,
            ]);

            if ($paid) {
                Payment::create([
                    'order_id'      => $order->id,
                    'method'        => $method,
                    'amount'        => $totals['total'],
                    'received'      => $received,
                    'change_amount' => $change,
                    'confirmed_by'  => $user->id,
                ]);
            }

            if ($tableId) {
                DiningTable::where('id', $tableId)->update(['status' => 'OCCUPIED']);
            }

            $order->setAttribute('change_amount', $change);

            return $order;
        });
    }

    /**
     * Pesanan dari website pelanggan / QR meja.
     * Selalu PENDING + belum dibayar; harga dihitung ulang di server.
     * @throws OrderException
     */
    public function createFromWeb(array $data, ?DiningTable $table): Order
    {
        // Batas pesanan menunggu konfirmasi: per nomor HP (website) atau per meja (QR meja tanpa nomor HP).
        $phone = trim((string) ($data['customer_phone'] ?? ''));
        $recentQuery = Order::where('status', 'PENDING')->where('created_at', '>=', now()->subHour());
        if ($phone !== '') {
            $recentQuery->where('customer_phone', $phone);
        } elseif ($table) {
            $recentQuery->where('dining_table_id', $table->id);
        }
        $recent = ($phone !== '' || $table) ? $recentQuery->count() : 0;

        if ($recent >= ($phone === '' ? 6 : 3)) {
            throw new OrderException('Anda sudah punya beberapa pesanan yang menunggu konfirmasi. Mohon tunggu kafe mengonfirmasi atau hubungi kafe.');
        }

        return DB::transaction(function () use ($data, $table, $phone) {
            $lines    = $this->buildLines($data['items']);
            $subtotal = (int) array_sum(array_column($lines, 'line_total'));

            $discount    = 0;
            $voucherId   = null;
            $voucherCode = null;
            if (! empty($data['voucher_code'])) {
                $v           = app(VoucherService::class)->consume($data['voucher_code'], $subtotal);
                $discount    = $v['discount'];
                $voucherId   = $v['voucher']->id;
                $voucherCode = $v['voucher']->code;
            }

            $totals = PriceCalculator::totals(
                $subtotal,
                $discount,
                (float) Setting::get('service_percent', 0),
                (float) Setting::get('tax_percent', 0)
            );

            $serviceType = $table ? 'DINE_IN' : ($data['service_type'] === 'DELIVERY' ? 'DELIVERY' : 'TAKEAWAY');

            if ($serviceType === 'DELIVERY' && trim((string) ($data['delivery_address'] ?? '')) === '') {
                throw new OrderException('Alamat pengantaran wajib diisi.');
            }

            $payLabel = [
                'CASHIER'  => 'Bayar di kasir',
                'QRIS'     => 'QRIS',
                'TRANSFER' => 'Transfer',
            ][$data['pay_pref'] ?? 'CASHIER'] ?? 'Bayar di kasir';

            $notes = trim(trim((string) ($data['notes'] ?? '')) . ' [Pembayaran: ' . $payLabel . ']');

            $order = Order::create([
                'uuid'             => (string) Str::uuid(),
                'order_number'     => $this->nextOrderNumber(),
                'source'           => $table ? 'QR_TABLE' : 'WEBSITE',
                'service_type'     => $serviceType,
                'dining_table_id'  => $table?->id,
                'customer_name'    => $data['customer_name'],
                'customer_phone'   => $phone !== '' ? $phone : null,
                'delivery_address' => $serviceType === 'DELIVERY' ? $data['delivery_address'] : null,
                'status'           => 'PENDING',
                'payment_status'   => 'UNPAID',
                'subtotal'         => $totals['subtotal'],
                'discount'         => $totals['discount'],
                'tax'              => $totals['tax'],
                'service_charge'   => $totals['service_charge'],
                'total'            => $totals['total'],
                'notes'            => $notes,
                'voucher_id'       => $voucherId,
                'voucher_code'     => $voucherCode,
                'created_by'       => null,
            ]);

            $this->saveItems($order, $lines);

            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'from_status' => null,
                'to_status'   => 'PENDING',
                'reason'      => $table ? 'Pesanan dari QR meja' : 'Pesanan dari website',
                'user_id'     => null,
            ]);

            return $order;
        });
    }

    /** Simpan baris pesanan. Item kasir dianggap langsung terkirim ke dapur pada ronde yang diberikan. */
    private function saveItems(Order $order, array $lines, int $round = 1, bool $sent = false): array
    {
        $saved = [];

        foreach ($lines as $line) {
            $item = OrderItem::create([
                'order_id'         => $order->id,
                'round'            => $round,
                'product_id'       => $line['product']->id,
                'name_snapshot'    => $line['product']->name,
                'variant_snapshot' => $line['variant']?->name,
                'unit_price'       => $line['unit'],
                'qty'              => $line['qty'],
                'line_total'       => $line['line_total'],
                'notes'            => $line['notes'],
                'sent_at'          => $sent ? now() : null,
            ]);

            foreach ($line['mods'] as $mod) {
                $item->modifiers()->create([
                    'name_snapshot' => $mod->name,
                    'price'         => $mod->price,
                ]);
            }

            $saved[] = $item;
        }

        return $saved;
    }

    /**
     * Langkah 9a: tambah item ke bill yang masih terbuka (belum dibayar) sebagai ronde baru.
     * Harga dihitung ulang di server; stok hanya dipotong untuk item baru.
     * Diskon yang sudah ada dipertahankan (nominal tetap, dibatasi subtotal baru).
     * @throws OrderException
     */
    public function addItems(Order $order, array $items, User $user): Order
    {
        return DB::transaction(function () use ($order, $items, $user) {
            $o = Order::lockForUpdate()->findOrFail($order->id);

            if (! in_array($o->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
                throw new OrderException('Pesanan ini sudah tidak bisa ditambah (status: ' . \App\Support\Label::status($o->status) . ').');
            }
            if ($o->payment_status !== 'UNPAID') {
                throw new OrderException('Pesanan ini sudah dibayar. Buat pesanan baru untuk tambahan.');
            }

            $lines = $this->buildLines($items);
            $round = ((int) OrderItem::where('order_id', $o->id)->max('round')) + 1;
            $saved = $this->saveItems($o, $lines, $round, true);

            $subtotal = (int) OrderItem::where('order_id', $o->id)->sum('line_total');
            $discount = min((int) $o->discount, $subtotal);
            $totals   = PriceCalculator::totals(
                $subtotal,
                $discount,
                (float) Setting::get('service_percent', 0),
                (float) Setting::get('tax_percent', 0)
            );

            $o->update([
                'subtotal'       => $totals['subtotal'],
                'discount'       => $totals['discount'],
                'tax'            => $totals['tax'],
                'service_charge' => $totals['service_charge'],
                'total'          => $totals['total'],
            ]);

            app(StockService::class)->consumeItems($o, collect($saved));

            if ($o->status === 'READY') {
                $o->update(['status' => 'PREPARING']);
                OrderStatusHistory::create([
                    'order_id'    => $o->id,
                    'from_status' => 'READY',
                    'to_status'   => 'PREPARING',
                    'reason'      => 'Tambahan pesanan (ronde ' . $round . ')',
                    'user_id'     => $user->id,
                ]);
            }

            $o->setAttribute('round', $round);

            return $o;
        });
    }

    // ------------------------------------------------------------------

    private function buildLines(array $items): array
    {
        $ids = collect($items)->pluck('product_id')->unique()->values()->all();

        $products = Product::whereIn('id', $ids)
            ->where('is_active', true)
            ->with(['variants', 'modifierGroups.modifiers'])
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($items as $it) {
            $p = $products->get((int) $it['product_id']);
            if (! $p) {
                throw new OrderException('Ada produk yang sudah tidak tersedia. Muat ulang halaman kasir.');
            }

            // Varian
            $variant = null;
            if (! empty($it['variant_id'])) {
                $variant = $p->variants->firstWhere('id', (int) $it['variant_id']);
                if (! $variant) {
                    throw new OrderException("Varian untuk {$p->name} tidak valid. Muat ulang halaman kasir.");
                }
            } elseif ($p->variants->isNotEmpty()) {
                throw new OrderException("Varian untuk {$p->name} belum dipilih.");
            }

            // Topping / modifier
            $modIds   = array_values(array_unique(array_map('intval', $it['modifier_ids'] ?? [])));
            $mods     = [];
            $perGroup = [];

            foreach ($modIds as $mid) {
                $found = null;
                foreach ($p->modifierGroups as $g) {
                    $m = $g->modifiers->firstWhere('id', $mid);
                    if ($m && $m->is_active) {
                        $found = [$g, $m];
                        break;
                    }
                }
                if (! $found) {
                    throw new OrderException("Pilihan topping untuk {$p->name} tidak valid. Muat ulang halaman kasir.");
                }
                $perGroup[$found[0]->id] = ($perGroup[$found[0]->id] ?? 0) + 1;
                $mods[] = $found[1];
            }

            foreach ($p->modifierGroups as $g) {
                $hasActive = $g->modifiers->where('is_active', true)->isNotEmpty();
                $count     = $perGroup[$g->id] ?? 0;

                if ($count > $g->max_select) {
                    throw new OrderException("Pilihan {$g->name} untuk {$p->name} melebihi batas ({$g->max_select}).");
                }
                if ($g->is_required && $hasActive && $count < 1) {
                    throw new OrderException("{$g->name} untuk {$p->name} wajib dipilih.");
                }
            }

            $unit = (int) $p->price + (int) ($variant?->price_diff ?? 0);
            foreach ($mods as $m) {
                $unit += (int) $m->price;
            }
            $unit = max(0, $unit);
            $qty  = (int) $it['qty'];

            $lines[] = [
                'product'    => $p,
                'variant'    => $variant,
                'mods'       => $mods,
                'qty'        => $qty,
                'notes'      => $it['notes'] ?? null,
                'unit'       => $unit,
                'line_total' => $unit * $qty,
            ];
        }

        return $lines;
    }

    private function discountAmount(array $d, int $subtotal, User $user): int
    {
        $type  = $d['type'] ?? null;
        $value = (int) ($d['value'] ?? 0);

        if ($value <= 0 || ! $type) {
            return 0;
        }

        if (! $user->can_do('pos.discount')) {
            throw new OrderException('Anda tidak memiliki izin memberi diskon.');
        }

        $amount = $type === 'PERCENT'
            ? (int) round($subtotal * min($value, 100) / 100)
            : $value;

        return min($amount, $subtotal);
    }

    /** Nomor urut harian, aman dari kembar (dikunci di dalam transaksi). */
    private function nextOrderNumber(): string
    {
        $date = now()->toDateString();

        DB::table('order_number_sequences')->insertOrIgnore([
            'seq_date'    => $date,
            'last_number' => 0,
        ]);

        $seq = DB::table('order_number_sequences')
            ->where('seq_date', $date)
            ->lockForUpdate()
            ->first();

        $n = ((int) $seq->last_number) + 1;

        DB::table('order_number_sequences')
            ->where('seq_date', $date)
            ->update(['last_number' => $n]);

        $prefix = preg_replace('/[^A-Za-z0-9]/', '', (string) Setting::get('order_number_prefix', 'OVI')) ?: 'OVI';

        return $prefix . '-' . now()->format('ymd') . '-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
