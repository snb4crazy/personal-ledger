<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReportPeriod
{
    public function fromRequest(Request $request): array
    {
        $today = now();
        $data = Validator::make($request->query(), [
            'from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ])->validate();
        $from = $data['from'] ?? $today->copy()->startOfYear()->toDateString();
        $to = $data['to'] ?? $today->toDateString();
        Validator::make(['from' => $from, 'to' => $to], [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ])->validate();

        return [$from, $to];
    }
}
