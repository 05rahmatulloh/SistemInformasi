<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KriteriaRequest extends FormRequest {
    public function authorize(): bool { return $this->user()?->role === 'admin'; }

    public function rules(): array {
        $id = $this->route('kriteria')?->id; // null saat store
        return [
            'kode_kriteria' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9_-]+$/',
                                Rule::unique('kriterias', 'kode_kriteria')->ignore($id)],
            'nama_kriteria' => ['required', 'string', 'max:100'],
            'jenis'         => ['required', 'in:benefit,cost'],
            'bobot'         => ['required', 'numeric', 'min:0.0001', 'max:9999.9999'],
            'keterangan'    => ['nullable', 'string', 'max:1000'],
            'urutan'        => ['nullable', 'integer', 'min:0', 'max:65000'],
        ];
    }

    public function messages(): array {
        return [
            'kode_kriteria.regex'  => 'Kode hanya boleh huruf, angka, strip, dan underscore.',
            'kode_kriteria.unique' => 'Kode kriteria sudah dipakai.',
            'bobot.min'            => 'Bobot harus lebih dari 0.',
        ];
    }
}
