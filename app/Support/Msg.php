<?php

namespace App\Support;

/** Pesan validasi berbahasa Indonesia. */
class Msg
{
    public static function messages(): array
    {
        return [
            'required'    => ':attribute wajib diisi.',
            'integer'     => ':attribute harus berupa angka bulat.',
            'min.numeric' => ':attribute minimal :min.',
            'max.numeric' => ':attribute maksimal :max.',
            'min.array'   => ':attribute minimal :min item.',
            'max.array'   => ':attribute maksimal :max item.',
            'max.string'  => ':attribute maksimal :max karakter.',
            'max.file'    => 'Ukuran :attribute maksimal :max KB.',
            'unique'      => ':attribute sudah dipakai.',
            'exists'      => ':attribute tidak valid.',
            'in'          => ':attribute tidak valid.',
            'image'       => ':attribute harus berupa gambar.',
            'mimes'       => ':attribute harus berformat jpg, png, atau webp.',
            'array'       => ':attribute tidak valid.',
        ];
    }

    public static function attributes(): array
    {
        return [
            'name'        => 'Nama',
            'category_id' => 'Kategori',
            'sku'         => 'Kode/SKU',
            'description' => 'Deskripsi',
            'price'       => 'Harga',
            'image'       => 'Gambar',
            'sort_order'  => 'Urutan',
            'max_select'  => 'Maksimal pilihan',
            'items'       => 'Daftar pilihan',
        ];
    }
}
