<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\OrderService;
use App\Support\MenuData;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Website pelanggan (tanpa login): beranda, menu + pemesanan, lacak pesanan, privasi. */
class PublicController extends Controller
{
    public function home(Request $request)
    {
        // Aplikasi HP (WebView Android) langsung masuk ke area staf.
        if (preg_match('/; wv\)/', (string) $request->userAgent())) {
            return redirect()->route('dashboard');
        }

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name']);

        // Menu pilihan (maks. 6): terlaris didahulukan, lalu produk berfoto, lalu urut nama.
        Product::clearExpiredSoldOut();
        $best = MenuData::bestSellerIds();
        $base = Product::where('is_active', true)
            ->where('is_sold_out', false)
            ->whereIn('category_id', $categories->pluck('id'));

        $bestProducts = $best
            ? (clone $base)->whereIn('id', $best)->get()->sortBy(fn ($p) => array_search($p->id, $best, true))
            : collect();

        $others = (clone $base)
            ->orderByRaw('image_path IS NULL')
            ->orderBy('name')
            ->limit(12)
            ->get()
            ->reject(fn ($p) => in_array($p->id, $best, true));

        $featured = $bestProducts->concat($others)->take(6)->values();

        return view('public.home', [
            'open'       => $this->onlineOpen(),
            'categories' => $categories,
            'featured'   => $featured,
            'best'       => $best,
            'about'      => (string) Setting::get('about_text', ''),
        ]);
    }

    /** Alamat dalam QR meja: simpan meja di sesi lalu buka menu. */
    public function tableLanding(string $token)
    {
        $table = DiningTable::where('qr_token', $token)->where('is_active', true)->first();

        if ($table) {
            session(['table_token' => $table->qr_token]);
        }

        return redirect()->route('menu');
    }

    public function menu(Request $request)
    {
        $table = $this->tableFromSession();

        $cfg = MenuData::build() + [
            'table'        => $table ? ['label' => $table->label] : null,
            'open'         => $this->onlineOpen(),
            'qrisNote'     => (string) Setting::get('qris_note', ''),
            'transferNote' => (string) Setting::get('transfer_note', ''),
            'tax'          => (float) Setting::get('tax_percent', 0),
            'service'      => (float) Setting::get('service_percent', 0),
            'orderUrl'     => route('web.order'),
            'trackUrl'     => route('track'),
            'voucherUrl'   => route('web.voucher'),
        ];

        return view('public.menu', ['cfg' => $cfg]);
    }

    public function order(Request $request, OrderService $service)
    {
        if (! $this->onlineOpen()) {
            return response()->json(['message' => 'Pemesanan online sedang ditutup. Silakan datang langsung atau coba lagi nanti.'], 422);
        }

        // Kolom jebakan untuk bot: manusia tidak mengisinya.
        if ($request->filled('website')) {
            return response()->json(['message' => 'Permintaan ditolak.'], 422);
        }

        // Pesan dari meja kafe (QR): nomor HP boleh dikosongkan. Pesan dari website/rumah: wajib (untuk melacak).
        $atTable = $this->tableFromSession() !== null;

        $messages = array_merge(Msg::messages(), [
            'items.required'          => 'Keranjang masih kosong.',
            'customer_name.required'  => 'Nama wajib diisi.',
            'customer_phone.required' => 'Nomor HP wajib diisi.',
            'pay_pref.required'       => 'Pilih pembayaran lewat QRIS atau transfer.',
            'pay_pref.in'             => 'Pesanan yang diantar dibayar lewat QRIS atau transfer.',
            'customer_phone.regex'    => 'Nomor HP tidak valid.',
        ]);

        $data = $request->validate([
            'customer_name'          => ['required', 'string', 'max:100'],
            'customer_phone'         => [$atTable ? 'nullable' : 'required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'service_type'           => ['required', Rule::in(['TAKEAWAY', 'DELIVERY', 'DINE_IN'])],
            'delivery_address'       => ['nullable', 'string', 'max:300'],
            'notes'                  => ['nullable', 'string', 'max:250'],
            // Bayar di kasir: boleh untuk makan di meja dan ambil sendiri. Pesanan DIANTAR wajib QRIS atau transfer.
            'pay_pref'               => (! $atTable && $request->input('service_type') === 'DELIVERY')
                ? ['required', Rule::in(['QRIS', 'TRANSFER'])]
                : ['nullable', Rule::in(['CASHIER', 'QRIS', 'TRANSFER'])],
            'voucher_code'           => ['nullable', 'string', 'max:40'],
            'items'                  => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id'     => ['required', 'integer'],
            'items.*.variant_id'     => ['nullable', 'integer'],
            'items.*.qty'            => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.notes'          => ['nullable', 'string', 'max:150'],
            'items.*.modifier_ids'   => ['nullable', 'array'],
            'items.*.modifier_ids.*' => ['integer'],
        ], $messages, Msg::attributes());

        try {
            $order = $service->createFromWeb($data, $this->tableFromSession());
        } catch (OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok'    => true,
            'order' => [
                'number' => $order->order_number,
                'total'  => (int) $order->total,
            ],
        ]);
    }

    public function track(Request $request)
    {
        // Pelacakan hanya untuk pesanan dari website / dari rumah. Pelanggan yang sedang di meja kafe tidak melacak.
        if ($this->tableFromSession()) {
            return redirect()->route('menu');
        }

        $order = null;
        $error = null;
        $code  = trim((string) $request->input('code', ''));

        if ($request->isMethod('post')) {
            $request->validate([
                'code'  => ['required', 'string', 'max:40'],
                'phone' => ['required', 'string', 'max:20'],
            ], [
                'code.required'  => 'Kode pesanan wajib diisi.',
                'phone.required' => 'Nomor HP wajib diisi.',
            ]);

            $found = Order::where('order_number', $code)
                ->where('source', 'WEBSITE')
                ->with(['items.modifiers', 'table'])
                ->first();

            if ($found && $this->samePhone((string) $found->customer_phone, (string) $request->input('phone'))) {
                $order = $found;
            } else {
                $error = 'Pesanan tidak ditemukan. Periksa kode pesanan dan nomor HP Anda.';
            }
        }

        return view('public.track', [
            'order' => $order,
            'error' => $error,
            'code'  => $code,
            'phone' => (string) $request->input('phone', ''),
        ]);
    }

    public function privacy()
    {
        return view('public.privacy');
    }

    // ------------------------------------------------------------------

    private function onlineOpen(): bool
    {
        return Setting::get('online_ordering', '1') === '1';
    }

    private function tableFromSession(): ?DiningTable
    {
        $token = session('table_token');
        if (! $token) {
            return null;
        }

        $table = DiningTable::where('qr_token', $token)->where('is_active', true)->first();
        if (! $table) {
            session()->forget('table_token');
        }

        return $table;
    }

    /** Cocokkan nomor HP dari 9 angka terakhir (abaikan +62/0 dan spasi). */
    private function samePhone(string $a, string $b): bool
    {
        $a = substr(preg_replace('/\D/', '', $a), -9);
        $b = substr(preg_replace('/\D/', '', $b), -9);

        return strlen($a) >= 8 && $a === $b;
    }
}
