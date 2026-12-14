<?php

namespace App\Http\Requests;

use App\Models\Pengaduan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePengaduanAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        // Sesuaikan jika struktur role di tabel users menggunakan kolom/method berbeda
        return ($user->role ?? null) === 'admin' || ($user->is_admin ?? false) === true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(Pengaduan::STATUS)],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status pengaduan wajib dipilih.',
            'status.in' => 'Status pengaduan tidak valid.',
            'catatan_admin.max' => 'Catatan admin maksimal 2000 karakter.',
        ];
    }
}