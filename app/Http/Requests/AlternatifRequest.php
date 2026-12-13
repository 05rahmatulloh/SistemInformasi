<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlternatifRequest extends FormRequest {
    public function authorize(): bool { return $this->user()?->role === 'admin'; }

    public function rules(): array {
        $id = $this->route('alternatif')?->id;
        return [
            'nim'            => ['required', 'string', 'max:20', Rule::unique('alternatifs', 'nim')->ignore($id)],
            'nama_mahasiswa' => ['required', 'string', 'max:120'],
            'prodi'          => ['required', 'string', 'max:100'],
            'semester'       => ['required', 'integer', 'between:1,14'],
            'status_manual_narasumber' => ['nullable', 'in:Layak,Dipertimbangkan,Tidak Layak'],
        ];
    }

    public function messages(): array { return ['nim.unique' => 'NIM sudah terdaftar.']; }
}
