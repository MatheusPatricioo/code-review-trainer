<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Requests;

use App\Modules\Orders\Data\PlaceOrderData;
use Illuminate\Foundation\Http\FormRequest;

final class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1', 'max:'.config('orders.max_lines_per_order')],
            'lines.*.product_id' => ['required', 'integer', 'distinct'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }

    public function toData(): PlaceOrderData
    {
        $quantities = [];

        foreach ($this->validated('lines') as $line) {
            $quantities[(int) $line['product_id']] = (int) $line['quantity'];
        }

        return new PlaceOrderData($this->user()->id, $quantities, $this->validated('coupon_code'), $this->validated('idempotency_key'));
    }
}
