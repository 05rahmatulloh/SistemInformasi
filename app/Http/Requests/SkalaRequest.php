<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SkalaRequest extends FormRequest {
    public function authorize(): bool { return $this->user()?->role === 'admin'; }

    public function rules(): array {
        $kriteria = $this->route('kriteria');
        $skalaId  = $this->route('skala')?->id;
        return [
            // WP memangkatkan nilai: nilai 0 atau negatif merusak perhitungan (pangkat negatif untuk cost), maka wajib > 0
            'nilai_skala' => ['required', 'numeric', 'gt:0', 'max:999999.99',
                Rule::unique('skala_penilaians', 'nilai_skala')->where('kriteria_id', $kriteria->id)->ignore($skalaId)],
            'deskripsi_rentang' => ['required', 'string', 'max:150'],
        ];
    }

    public function messages(): array {
        return [
            'nilai_skala.gt'     => 'Nilai skala harus lebih dari 0 (syarat perhitungan Weighted Product).',
            'nilai_skala.unique' => 'Nilai skala ini sudah ada pada kriteria tersebut.',
        ];
    }
}
