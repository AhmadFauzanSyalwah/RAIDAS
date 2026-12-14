<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePengaduanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('firebase_user') !== null;
    }

    public function rules(): array
    {
        return [
            'kategori' => [
                'required',
                'string',
                Rule::in(\App\Models\Pengaduan::KATEGORI),
            ],
            'lokasi' => [
                'nullable',
                'string',
                'max:150',
            ],
            'deskripsi' => [
                'required',
                'string',
                'min:5',
                'max:2000',
            ],
            'foto' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
            ],
        ];
    }
}