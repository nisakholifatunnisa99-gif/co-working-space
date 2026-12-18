<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreSpaceBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->canLogin();
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'start_hour' => ['required', 'integer', 'between:0,23'],
            'duration' => ['required', 'integer', 'between:1,8'],
            'participants' => ['required', 'integer', 'min:1', 'max:100'],
            'seat_ids' => ['nullable', 'array'],
            'seat_ids.*' => ['integer', 'min:1'],
            'paket_menu_id' => ['nullable', 'integer', 'min:1'],
            'bonus_id' => ['nullable', 'integer', 'min:1'],
            'addons' => ['nullable', 'array'],
            'addons.*.id_menu' => ['nullable', 'integer', 'min:1', 'required_without:addons.*.id_paket_menu'],
            'addons.*.id_paket_menu' => ['nullable', 'integer', 'min:1', 'required_without:addons.*.id_menu'],
            'addons.*.qty' => ['required_with:addons', 'integer', 'min:1', 'max:50'],
            'poin_digunakan' => ['nullable', 'integer', 'min:0'],
            'agree_snk' => ['accepted'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Tanggal penggunaan wajib dipilih.',
            'date.date_format' => 'Format tanggal tidak valid (YYYY-MM-DD).',
            'start_hour.required' => 'Jam mulai wajib dipilih.',
            'duration.required' => 'Durasi penggunaan wajib dipilih.',
            'duration.between' => 'Durasi pemesanan harus antara 1 sampai 8 jam.',
            'participants.required' => 'Jumlah peserta wajib diisi.',
            'participants.min' => 'Minimal 1 peserta.',
            'agree_snk.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan sebelum melanjutkan pemesanan.',
        ];
    }
}
