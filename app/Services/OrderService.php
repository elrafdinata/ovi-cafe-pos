<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\CashShift;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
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
        // Langkah 8r: transaksi kasir wajib di dalam shift yang terbuka (pesanan dari website tidak lewat sini).
        if (! CashShift::where('status', 'OPEN')->exists()) {
            throw new OrderException('Shift kasir belum dibuka. Buka shift dulu (menu Kas & shift) sebelum mencatat transaksi.');
        }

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

            $this->saveItems($order, $lines);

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
     * Langkah 8t: menambah item ke pesanan kasir yang BELUM DIBAYAR dan masih berjalan.
     * Total dihitung ulang di server; stok bahan hanya berkurang untuk item baru.
     * Mengembalikan [pesanan, id item baru pertama, jumlah porsi baru].
     * @throws OrderException
     */
    public function appendFromPos(Order $order, array $items, User $user): array
    {
        if (! CashShift::where('status', 'OPEN')->exists()) {
            throw new OrderException('Shift kasir belum dibuka. Buka shift dulu (menu Kas & shift) sebelum mencatat transaksi.');
        }

        return DB::transaction(function () use ($order, $items, $user) {
            $o = Order::lockForUpdate()->findOrFail($order->id);

            if ($o->payment_status !== 'UNPAID') {
                throw new OrderException('Pesanan ini sudah dibayar, jadi tidak bisa ditambah. Buat pesanan baru.');
            }
            if (! in_array($o->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
                throw new OrderException('Pesanan ini sudah selesai, dibatalkan, atau belum dikonfirmasi, jadi tidak bisa ditambah.');
            }
            if ($o->voucher_id) {
                throw new OrderException('Pesanan ini memakai voucher, jadi tidak bisa ditambah. Buat pesanan baru.');
            }

            $maxBefore = (int) OrderItem::where('order_id', $o->id)->max('id');

            $lines = $this->buildLines($items);
            $added = (int) array_sum(array_column($lines, 'line_total'));
            $qty   = (int) array_sum(array_column($lines, 'qty'));

            $subtotal = (int) $o->subtotal + $added;
            $discount = min((int) $o->discount, $subtotal);   // diskon manual tetap sebesar nominalnya
            $totals   = PriceCalculator::totals(
                $subtotal,
                $discount,
                (float) Setting::get('service_percent', 0),
                (float) Setting::get('tax_percent', 0)
            );

            $this->saveItems($o, $lines);

            $newItems = OrderItem::where('order_id', $o->id)->where('id', '>', $maxBefore)->with('modifiers')->orderBy('id')->get();

            // Stok hanya untuk item baru (stok item lama sudah dikurangi saat pesanan dikonfirmasi).
            app(StockService::class)->consumeForNewItems($o, $newItems);

            $from = $o->status;
            $o->fill([
                'subtotal'       => $totals['subtotal'],
                'discount'       => $totals['discount'],
                'tax'            => $totals['tax'],
                'service_charge' => $totals['service_charge'],
                'total'          => $totals['total'],
            ]);
            if ($from === 'READY') {
                $o->status = 'PREPARING';   // dapur perlu tahu ada tambahan
            }
            $o->save();

            OrderStatusHistory::create([
                'order_id'    => $o->id,
                'from_status' => $from === 'READY' ? 'READY' : null,
                'to_status'   => $o->status,
                'reason'      => 'Tambah pesanan: +' . $qty . ' porsi (' . $newItems->count() . ' baris)',
                'user_id'     => $user->id,
            ]);

            return [$o, (int) $newItems->first()->id, $qty];
        });
    }

    /**
     * Langkah 11: mengubah item pesanan kasir yang BELUM DIBAYAR dan masih berjalan:
     * ubah jumlah, hapus item (jumlah 0), ubah catatan item. Total dihitung ulang di server,
     * stok bahan disesuaikan, perubahan dicatat di riwayat status. Menambah item memakai appendFromPos.
     * $changes = [item_id => ['qty' => int, 'notes' => ?string]] (hanya yang dikirim diperiksa; tidak berubah = diabaikan).
     * Alasan WAJIB bila ada porsi dikurangi/dihapus dan pesanan sudah Diproses/Siap (sudah di dapur).
     * Mengembalikan [pesanan, daftar ringkasan perubahan, ada pengurangan?].
     * @throws OrderException
     */
    public function updateItems(Order $order, array $changes, ?string $reason, User $user, ?string $customerName = null): array
    {
        if (! CashShift::where('status', 'OPEN')->exists()) {
            throw new OrderException('Shift kasir belum dibuka. Buka shift dulu (menu Kas & shift) sebelum mengubah pesanan.');
        }

        return DB::transaction(function () use ($order, $changes, $reason, $user, $customerName) {
            $o = Order::lockForUpdate()->findOrFail($order->id);

            if ($o->payment_status !== 'UNPAID') {
                throw new OrderException('Pesanan ini sudah dibayar, jadi tidak bisa diubah. Batalkan lalu buat pesanan baru bila perlu.');
            }
            if (! in_array($o->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
                throw new OrderException('Pesanan ini sudah selesai, dibatalkan, atau belum dikonfirmasi, jadi tidak bisa diubah.');
            }
            if ($o->voucher_id) {
                throw new OrderException('Pesanan ini memakai voucher, jadi tidak bisa diubah. Batalkan lalu buat pesanan baru.');
            }

            $items = OrderItem::where('order_id', $o->id)->with('modifiers')->orderBy('id')->get()->keyBy('id');

            $deltas    = [];
            $summary   = [];
            $reduced   = false;
            $increased = false;
            $keep      = $items->count();

            foreach ($changes as $id => $ch) {
                $it = $items->get((int) $id);
                if (! $it) {
                    throw new OrderException('Ada item yang tidak ada lagi di pesanan ini. Muat ulang halaman lalu coba lagi.');
                }

                $label  = $it->name_snapshot . ($it->variant_snapshot ? ' (' . $it->variant_snapshot . ')' : '');
                $oldQty = (int) $it->qty;
                $newQty = array_key_exists('qty', $ch) ? (int) $ch['qty'] : $oldQty;
                if ($newQty < 0 || $newQty > 99) {
                    throw new OrderException("Jumlah {$label} harus 0 sampai 99.");
                }

                $notes = array_key_exists('notes', $ch) ? trim((string) $ch['notes']) : (string) $it->notes;
                $notes = $notes === '' ? null : mb_substr($notes, 0, 150);

                if ($newQty === 0) {
                    $deltas[] = [$it->product_id, -$oldQty];
                    $summary[] = $label . ' dihapus (' . $oldQty . ')';
                    $reduced = true;
                    $keep--;
                    $it->modifiers()->delete();
                    $it->delete();
                    continue;
                }

                $dirty = false;
                if ($newQty !== $oldQty) {
                    $deltas[] = [$it->product_id, $newQty - $oldQty];
                    $summary[] = $label . ' ' . $oldQty . '→' . $newQty;
                    if ($newQty < $oldQty) { $reduced = true; } else { $increased = true; }
                    $it->qty        = $newQty;
                    $it->line_total = (int) $it->unit_price * $newQty;
                    $dirty = true;
                }
                if ($notes !== ($it->notes === '' ? null : $it->notes)) {
                    $summary[] = 'catatan ' . $label . ' diubah';
                    $it->notes = $notes;
                    $dirty = true;
                }
                if ($dirty) {
                    $it->save();
                }
            }

            // Nama pelanggan (opsional; kosong = hapus nama). null = tidak dikirim, tidak diubah.
            if ($customerName !== null) {
                $newName = trim($customerName);
                $newName = $newName === '' ? null : mb_substr($newName, 0, 100);
                $oldName = $o->customer_name === '' ? null : $o->customer_name;
                if ($newName !== $oldName) {
                    $summary[] = $newName === null
                        ? 'nama pelanggan dihapus (' . $oldName . ')'
                        : 'nama pelanggan ' . ($oldName !== null ? $oldName . '→' : '') . $newName;
                    $o->customer_name = $newName;
                }
            }

            if (! $summary) {
                throw new OrderException('Tidak ada perubahan untuk disimpan.');
            }
            if ($keep < 1) {
                throw new OrderException('Pesanan tidak boleh kosong. Untuk membatalkan seluruh pesanan, pakai tombol Batalkan pesanan.');
            }

            $reason = trim((string) $reason);
            if ($reduced && $reason === '' && in_array($o->status, ['PREPARING', 'READY'], true)) {
                throw new OrderException('Isi alasan pengurangan: pesanan ini sudah masuk dapur.');
            }

            // Stok: porsi bertambah -> kurangi stok; berkurang/dihapus -> kembalikan.
            app(StockService::class)->adjustForEdit($o, $deltas);

            $subtotal = (int) OrderItem::where('order_id', $o->id)->sum('line_total');
            $discount = min((int) $o->discount, $subtotal);   // diskon manual tetap sebesar nominalnya
            $totals   = PriceCalculator::totals(
                $subtotal,
                $discount,
                (float) Setting::get('service_percent', 0),
                (float) Setting::get('tax_percent', 0)
            );

            $from = $o->status;
            $o->fill([
                'subtotal'       => $totals['subtotal'],
                'discount'       => $totals['discount'],
                'tax'            => $totals['tax'],
                'service_charge' => $totals['service_charge'],
                'total'          => $totals['total'],
            ]);
            if ($increased && $from === 'READY') {
                $o->status = 'PREPARING';   // dapur perlu tahu ada tambahan
            }
            $o->save();

            $text = 'Ubah pesanan: ' . implode('; ', $summary) . ($reason !== '' ? ' — alasan: ' . $reason : '');
            OrderStatusHistory::create([
                'order_id'    => $o->id,
                'from_status' => $from === $o->status ? null : $from,
                'to_status'   => $o->status,
                'reason'      => Str::limit($text, 250, '…'),
                'user_id'     => $user->id,
            ]);

            return [$o->fresh(), $summary, $reduced];
        });
    }

    /**
     * Langkah 12: PISAH BILL (khusus pesanan BELUM DIBAYAR). Item/porsi yang dipilih dipindah ke pesanan (bill) BARU
     * yang juga belum dibayar; tiap bill dibayar sendiri-sendiri. Aturan sama dengan Ubah pesanan: status
     * Dikonfirmasi/Diproses/Siap, tanpa voucher, shift terbuka. Bisa memindah sebagian jumlah satu baris
     * (mis. 1 dari 2 porsi). Meja, jenis layanan, dan nama pelanggan disalin. Diskon manual dibagi sebanding subtotal.
     * Stok bahan tidak berubah (kepemilikan catatan stok dipindah). KOT tidak dicetak ulang (dapur sudah menerima).
     * $moves = [item_id => jumlah yang dipindah]. Mengembalikan [bill asal, bill baru, ringkasan].
     * @throws OrderException
     */
    public function splitUnpaid(Order $order, array $moves, User $user): array
    {
        if (! CashShift::where('status', 'OPEN')->exists()) {
            throw new OrderException('Shift kasir belum dibuka. Buka shift dulu (menu Kas & shift) sebelum memisah bill.');
        }

        return DB::transaction(function () use ($order, $moves, $user) {
            $o = Order::lockForUpdate()->findOrFail($order->id);

            if ($o->payment_status !== 'UNPAID') {
                throw new OrderException('Pesanan ini sudah dibayar, jadi tidak bisa dipisah. Pisah bill hanya untuk pesanan yang belum dibayar.');
            }
            if (! in_array($o->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
                throw new OrderException('Pesanan ini sudah selesai, dibatalkan, atau belum dikonfirmasi, jadi tidak bisa dipisah.');
            }
            if ($o->voucher_id) {
                throw new OrderException('Pesanan ini memakai voucher, jadi tidak bisa dipisah.');
            }

            $items = OrderItem::where('order_id', $o->id)->with('modifiers')->orderBy('id')->get()->keyBy('id');

            $picked = [];
            foreach ($moves as $id => $q) {
                $q = (int) $q;
                if ($q <= 0) {
                    continue;
                }
                $it = $items->get((int) $id);
                if (! $it) {
                    throw new OrderException('Ada item yang tidak ada lagi di pesanan ini. Muat ulang halaman lalu coba lagi.');
                }
                if ($q > (int) $it->qty) {
                    throw new OrderException('Jumlah yang dipindah untuk ' . $it->name_snapshot . ' melebihi jumlah di pesanan.');
                }
                $picked[(int) $id] = $q;
            }
            if (! $picked) {
                throw new OrderException('Pilih dulu item yang mau dipindah ke bill baru.');
            }

            $totalQty  = (int) $items->sum('qty');
            $movedQty  = (int) array_sum($picked);
            if ($movedQty >= $totalQty) {
                throw new OrderException('Sisakan minimal satu porsi di bill asal. Tidak perlu memisah bila semua item dipindah.');
            }

            // Bill baru: salinan data pesanan (belum dibayar, status sama dengan bill asal).
            $new = Order::create([
                'uuid'             => (string) Str::uuid(),
                'order_number'     => $this->nextOrderNumber(),
                'source'           => $o->source,
                'service_type'     => $o->service_type,
                'dining_table_id'  => $o->dining_table_id,
                'customer_name'    => $o->customer_name,
                'customer_phone'   => $o->customer_phone,
                'delivery_address' => $o->delivery_address,
                'status'           => $o->status,
                'payment_status'   => 'UNPAID',
                'subtotal'         => 0,
                'discount'         => 0,
                'tax'              => 0,
                'service_charge'   => 0,
                'total'            => 0,
                'notes'            => $o->notes,
                'created_by'       => $o->created_by,
                'confirmed_at'     => $o->confirmed_at ?? now(),
            ]);

            $pairs = [];
            foreach ($picked as $id => $q) {
                $it = $items->get($id);
                $pairs[] = [$it->product_id, $q];

                if ($q === (int) $it->qty) {
                    $it->order_id = $new->id;      // seluruh baris pindah (topping ikut)
                    $it->save();
                    continue;
                }

                // Sebagian porsi: kurangi baris asal, buat baris baru di bill baru (topping disalin).
                $it->qty        = (int) $it->qty - $q;
                $it->line_total = (int) $it->unit_price * (int) $it->qty;
                $it->save();

                $copy = OrderItem::create([
                    'order_id'         => $new->id,
                    'product_id'       => $it->product_id,
                    'name_snapshot'    => $it->name_snapshot,
                    'variant_snapshot' => $it->variant_snapshot,
                    'unit_price'       => $it->unit_price,
                    'qty'              => $q,
                    'line_total'       => (int) $it->unit_price * $q,
                    'notes'            => $it->notes,
                ]);
                foreach ($it->modifiers as $m) {
                    $copy->modifiers()->create(['name_snapshot' => $m->name_snapshot, 'price' => $m->price]);
                }
            }

            app(StockService::class)->transferForSplit($o, $new, $pairs);

            // Total kedua bill dihitung ulang. Diskon manual dibagi sebanding subtotal.
            $oldSub  = (int) $o->subtotal;
            $subOld  = (int) OrderItem::where('order_id', $o->id)->sum('line_total');
            $subNew  = (int) OrderItem::where('order_id', $new->id)->sum('line_total');
            $discNew = $oldSub > 0 ? (int) round((int) $o->discount * $subNew / $oldSub) : 0;
            $discNew = min($discNew, $subNew);
            $discOld = min(max(0, (int) $o->discount - $discNew), $subOld);

            $service = (float) Setting::get('service_percent', 0);
            $tax     = (float) Setting::get('tax_percent', 0);
            $tOld    = PriceCalculator::totals($subOld, $discOld, $service, $tax);
            $tNew    = PriceCalculator::totals($subNew, $discNew, $service, $tax);

            $was = (int) $o->total;
            $o->fill([
                'subtotal' => $tOld['subtotal'], 'discount' => $tOld['discount'], 'tax' => $tOld['tax'],
                'service_charge' => $tOld['service_charge'], 'total' => $tOld['total'],
            ])->save();
            $new->fill([
                'subtotal' => $tNew['subtotal'], 'discount' => $tNew['discount'], 'tax' => $tNew['tax'],
                'service_charge' => $tNew['service_charge'], 'total' => $tNew['total'],
            ])->save();

            OrderStatusHistory::create([
                'order_id'    => $o->id,
                'from_status' => null,
                'to_status'   => $o->status,
                'reason'      => 'Pisah bill: ' . $movedQty . ' porsi dipindah ke ' . $new->order_number
                                 . ' (Rp ' . number_format($was, 0, ',', '.') . ' → Rp ' . number_format($tOld['total'], 0, ',', '.') . ')',
                'user_id'     => $user->id,
            ]);
            OrderStatusHistory::create([
                'order_id'    => $new->id,
                'from_status' => null,
                'to_status'   => $new->status,
                'reason'      => 'Pisah bill dari ' . $o->order_number . ': ' . $movedQty . ' porsi',
                'user_id'     => $user->id,
            ]);

            return [$o->fresh(), $new->fresh(), $movedQty];
        });
    }

    /**
     * Langkah 8z: menyatukan 2 pesanan kasir atau lebih yang BELUM DIBAYAR menjadi satu.
     * Pesanan tujuan = yang paling lama (id terkecil). Semua item (beserta topping) pindah ke sana,
     * total dihitung ulang di server, pesanan sumber dibatalkan dengan alasan "Disatukan ke ...".
     * Meja dan jenis layanan mengikuti pesanan tujuan (pilihan Owner: bebas).
     * Stok bahan TIDAK dikembalikan (item masih dijual): catatan pengurangan stok ikut dipindah ke tujuan.
     * Mengembalikan [pesanan tujuan, jumlah porsi yang dipindah, daftar nomor pesanan sumber].
     * @throws OrderException
     */
    public function mergeUnpaid(array $ids, User $user): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (count($ids) < 2) {
            throw new OrderException('Pilih minimal 2 pesanan untuk disatukan.');
        }

        if (! CashShift::where('status', 'OPEN')->exists()) {
            throw new OrderException('Shift kasir belum dibuka. Buka shift dulu (menu Kas & shift) sebelum mencatat transaksi.');
        }

        return DB::transaction(function () use ($ids, $user) {
            // Kunci semua pesanan dengan urutan id yang tetap (mencegah saling tunggu).
            $orders = Order::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->with('table')->get();

            if ($orders->count() !== count($ids)) {
                throw new OrderException('Ada pesanan yang tidak ditemukan. Muat ulang daftar lalu coba lagi.');
            }

            foreach ($orders as $o) {
                if ($o->payment_status !== 'UNPAID') {
                    throw new OrderException($o->order_number . ' sudah dibayar, jadi tidak bisa disatukan.');
                }
                if (! in_array($o->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
                    throw new OrderException($o->order_number . ' sudah selesai, dibatalkan, atau belum dikonfirmasi, jadi tidak bisa disatukan.');
                }
                if ($o->voucher_id) {
                    throw new OrderException($o->order_number . ' memakai voucher, jadi tidak bisa disatukan.');
                }
            }

            $dest    = $orders->first();                    // id terkecil = paling lama
            $sources = $orders->slice(1)->values();
            $srcIds  = $sources->pluck('id')->all();

            $moved = (int) OrderItem::whereIn('order_id', $srcIds)->sum('qty');
            if ($moved <= 0) {
                throw new OrderException('Pesanan yang dipilih tidak berisi item, jadi tidak ada yang bisa disatukan.');
            }

            // Pindahkan item; topping ikut karena menempel ke item.
            OrderItem::whereIn('order_id', $srcIds)->update(['order_id' => $dest->id]);

            // Catatan pengurangan stok ikut pindah supaya pembatalan tujuan nanti mengembalikan stok dengan benar.
            StockMovement::where('ref_type', 'order')->whereIn('ref_id', $srcIds)->where('type', 'OUT_SALE')
                ->update(['ref_id' => $dest->id]);

            // Hitung ulang total: diskon manual semua pesanan dijumlah (dibatasi maks. subtotal).
            $subtotal = (int) OrderItem::where('order_id', $dest->id)->sum('line_total');
            $discount = min((int) $orders->sum('discount'), $subtotal);
            $totals   = PriceCalculator::totals(
                $subtotal,
                $discount,
                (float) Setting::get('service_percent', 0),
                (float) Setting::get('tax_percent', 0)
            );

            // Catatan asal pada pesanan tujuan (dapur dan kasir bisa melihat dari mana item datang).
            $lines = [];
            foreach ($sources as $s) {
                $where = $s->table ? 'Meja ' . $s->table->label : \App\Support\Label::service($s->service_type);
                $line  = 'Gabungan ' . $s->order_number . ' (' . $where . ')';
                if ($s->customer_name) {
                    $line .= ' - ' . $s->customer_name;
                }
                if ($s->delivery_address && $s->service_type === 'DELIVERY') {
                    $line .= ' - antar: ' . $s->delivery_address;
                }
                if ($s->notes) {
                    $line .= ': ' . $s->notes;
                }
                $lines[] = $line;
            }

            $from = $dest->status;
            $dest->fill([
                'subtotal'       => $totals['subtotal'],
                'discount'       => $totals['discount'],
                'tax'            => $totals['tax'],
                'service_charge' => $totals['service_charge'],
                'total'          => $totals['total'],
                'notes'          => trim(((string) $dest->notes !== '' ? $dest->notes . "\n" : '') . implode("\n", $lines)),
            ]);
            if (! $dest->customer_name) {
                $dest->customer_name = optional($sources->first(fn ($s) => $s->customer_name))->customer_name;
            }
            if (! $dest->customer_phone) {
                $dest->customer_phone = optional($sources->first(fn ($s) => $s->customer_phone))->customer_phone;
            }
            // Dapur perlu tahu ada tambahan: pesanan Siap yang menerima item dari pesanan belum siap kembali Diproses.
            if ($from === 'READY' && $sources->contains(fn ($s) => $s->status !== 'READY')) {
                $dest->status = 'PREPARING';
            }
            $dest->save();

            OrderStatusHistory::create([
                'order_id'    => $dest->id,
                'from_status' => $from === $dest->status ? null : $from,
                'to_status'   => $dest->status,
                'reason'      => 'Disatukan dari ' . $sources->pluck('order_number')->implode(', ') . ': +' . $moved . ' porsi',
                'user_id'     => $user->id,
            ]);

            // Batalkan pesanan sumber TANPA mengembalikan stok (item masih dijual di pesanan tujuan).
            foreach ($sources as $s) {
                $sFrom = $s->status;
                $was   = (int) $s->total;
                $s->fill([
                    'status'         => 'CANCELLED',
                    'cancel_reason'  => 'Disatukan ke ' . $dest->order_number,
                    'subtotal'       => 0,
                    'discount'       => 0,
                    'tax'            => 0,
                    'service_charge' => 0,
                    'total'          => 0,
                ]);
                $s->save();

                OrderStatusHistory::create([
                    'order_id'    => $s->id,
                    'from_status' => $sFrom,
                    'to_status'   => 'CANCELLED',
                    'reason'      => 'Disatukan ke ' . $dest->order_number . ' (Rp ' . number_format($was, 0, ',', '.') . ')',
                    'user_id'     => $user->id,
                ]);

                $this->releaseTableIfFree($s);
            }

            return [$dest->fresh(), $moved, $sources->pluck('order_number')->all()];
        });
    }

    /** Meja pesanan yang baru dibatalkan dibebaskan bila tidak ada pesanan aktif lain di meja itu. */
    private function releaseTableIfFree(Order $o): void
    {
        if (! $o->dining_table_id) {
            return;
        }

        $stillActive = Order::where('dining_table_id', $o->dining_table_id)
            ->where('id', '!=', $o->id)
            ->whereIn('status', OrderWorkflow::ACTIVE)
            ->exists();

        if (! $stillActive) {
            DiningTable::where('id', $o->dining_table_id)->update(['status' => 'AVAILABLE']);
        }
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

    private function saveItems(Order $order, array $lines): void
    {
        foreach ($lines as $line) {
            $item = OrderItem::create([
                'order_id'         => $order->id,
                'product_id'       => $line['product']->id,
                'name_snapshot'    => $line['product']->name,
                'variant_snapshot' => $line['variant']?->name,
                'unit_price'       => $line['unit'],
                'qty'              => $line['qty'],
                'line_total'       => $line['line_total'],
                'notes'            => $line['notes'],
            ]);

            foreach ($line['mods'] as $mod) {
                $item->modifiers()->create([
                    'name_snapshot' => $mod->name,
                    'price'         => $mod->price,
                ]);
            }
        }
    }

    // ------------------------------------------------------------------

    private function buildLines(array $items): array
    {
        Product::clearExpiredSoldOut();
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

            // Langkah 8u: produk bertanda Habis tidak bisa dipesan (kasir maupun website).
            if ($p->is_sold_out) {
                throw new OrderException("{$p->name} sedang habis. Hapus dari keranjang atau pilih menu lain.");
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
