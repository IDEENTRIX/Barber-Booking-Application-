<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpsertShopHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isShopOwner();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'hours' => ['required', 'array', 'min:1', 'max:7'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'hours.*.is_closed' => ['required', 'boolean'],
            'hours.*.open_time' => ['nullable', 'date_format:H:i'],
            'hours.*.close_time' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var array<int, array<string, mixed>> $hours */
            $hours = $this->input('hours', []);

            foreach ($hours as $index => $entry) {
                $isClosed = filter_var($entry['is_closed'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($isClosed) {
                    continue;
                }

                $open = $entry['open_time'] ?? null;
                $close = $entry['close_time'] ?? null;

                if (! is_string($open) || ! is_string($close)) {
                    $validator->errors()->add("hours.{$index}.open_time", 'Open and close times are required when the shop is open.');

                    continue;
                }

                if ($open >= $close) {
                    $validator->errors()->add("hours.{$index}.close_time", 'Close time must be after open time.');
                }
            }
        });
    }
}
