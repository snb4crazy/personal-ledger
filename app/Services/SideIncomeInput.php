<?php

namespace App\Services;

use App\Models\SideIncome;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidationValidator;

class SideIncomeInput
{
    public const CURRENCIES = ['EUR', 'USD', 'GBP', 'UAH', 'PLN'];

    public const TYPES = ['cash', 'check', 'gift_card', 'bank_transfer', 'other'];

    public const STATUSES = ['expected', 'received'];

    public function validate(array $input, ?SideIncome $item = null): array
    {
        $presence = $item ? 'sometimes' : 'required';
        $validator = Validator::make($input, [
            'amount' => [$presence, 'required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,9})\.[0-9]{2}$/', 'not_in:0.00'],
            'currency' => [$presence, 'required', 'string', Rule::in(self::CURRENCIES)],
            'status' => [$presence, 'required', 'string', Rule::in(self::STATUSES)],
            'type' => [$presence, 'required', 'string', Rule::in(self::TYPES)],
            'received_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'institution' => ['sometimes', 'nullable', 'string', 'max:255'],
            'evidence_url' => ['sometimes', 'nullable', 'string', 'url:https', 'max:2048'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ]);
        $validator->after(function (ValidationValidator $validator) use ($input, $item): void {
            $status = array_key_exists('status', $input) ? $input['status'] : $item?->status;
            $date = array_key_exists('received_on', $input) ? $input['received_on'] : $item?->received_on;
            if ($status === 'received' && ($date === null || $date === '')) {
                $validator->errors()->add('received_on', 'A receipt date is required for received income.');
            }
            if ($status === 'expected' && $date !== null && $date !== '') {
                $validator->errors()->add('received_on', 'A receipt date can only be set for received income.');
            }
        });

        $data = $validator->validate();
        if (array_key_exists('amount', $data)) {
            [$whole, $fraction] = explode('.', $data['amount']);
            $data['amount_minor'] = ((int) $whole * 100) + (int) $fraction;
            unset($data['amount']);
        }

        return $data;
    }
}
