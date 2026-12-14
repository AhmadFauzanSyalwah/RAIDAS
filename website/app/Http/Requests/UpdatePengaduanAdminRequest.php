<?php

namespace App\Http\Requests;

use App\Models\Pengaduan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePengaduanAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        $operator = $this->user();

        if (! $operator) {
            return false;
        }

        return $operator instanceof \App\Models\Operator
            && (int) $operator->id_operator === 1;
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