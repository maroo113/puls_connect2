<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\SupplyRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupplyRequestStatusRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::in([
                    SupplyRequest::STATUS_ACCEPTED,
                    SupplyRequest::STATUS_REJECTED,
                    SupplyRequest::STATUS_COMPLETED,
                ]),
            ],
        ];
    }
}
