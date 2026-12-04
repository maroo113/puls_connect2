<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'active' => ['required', 'string', 'min:2', 'max:255'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            // تُستخدم من الإدارة فقط عند إضافة دواء لصيدلية محددة.
            'pharmacy_id' => ['nullable', 'integer', 'exists:pharmacies,id'],
        ];
    }
}
