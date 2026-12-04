<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'store_name'          => 'OVI CAFE [TBD_OWNER]',
            'store_address'       => '[TBD_OWNER] alamat belum diisi',
            'store_phone'         => '[TBD_OWNER]',
            'opening_hours'       => '[TBD_OWNER]',
            'tax_percent'         => '0',
            'service_percent'     => '0',
            'paper_width'         => '58',
            'order_number_prefix' => 'OVI',
            'receipt_footer'      => 'Terima kasih sudah berkunjung!',
            'allow_negative_stock'=> '0',
            'qris_note'           => '[TBD_OWNER] info QRIS belum diisi',
            'transfer_note'       => '[TBD_OWNER] nomor rekening belum diisi',
        ];

        foreach ($defaults as $key => $value) {
            Setting::put($key, $value);
        }
    }
}
