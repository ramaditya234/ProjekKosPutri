<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class KirimBuktiRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tgl_transfer' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'metode_pembayaran' => ['required', 'string', 'max:40'],
            'nominal' => ['required', 'integer', 'min:1'],
            'bukti_tf' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'tgl_transfer.*' => 'Pilih tanggal transfer yang valid sampai hari ini.',
            'metode_pembayaran.*' => 'Isi bank atau metode pembayaran, maksimal 40 karakter.',
            'nominal.*' => 'Periksa kembali nominal tagihan.',
            'bukti_tf.*' => 'Unggah bukti JPG, PNG, WebP atau PDF maksimal 5 MB.',
        ];
    }
}
