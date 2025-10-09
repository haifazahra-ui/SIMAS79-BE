<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaskRequest extends FormRequest
{
    public function authorize()
    {
        // ubah sesuai kebutuhan auth, default true untuk development / API terbuka
        return true;
    }

    public function rules()
    {
        return [
            'title'   => 'required|string|max:255',
            // gunakan sometimes supaya update tanpa field is_done tetap bekerja
            'is_done' => 'sometimes|boolean',
        ];
    }

    public function messages()
    {
        return [
            'title.required' => 'Title wajib diisi.',
            'title.max'      => 'Title maksimal 255 karakter.',
            'is_done.boolean' => 'is_done harus bernilai boolean (true/false).',
        ];
    }
}