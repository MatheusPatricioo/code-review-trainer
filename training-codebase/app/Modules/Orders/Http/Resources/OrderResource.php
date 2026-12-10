<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderLine;
use App\Shared\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
final class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'total' => $this->total()->format(),
            'shipping' => Money::ofCents($this->shipping_cents, $this->currency)->format(),
            'placed_at' => $this->created_at->toIso8601String(),
            'lines' => $this->whenLoaded('lines', fn (): array => $this->lines->map(fn (OrderLine $line): array => [
                'sku' => $line->sku,
                'name' => $line->name,
                'quantity' => $line->quantity,
                'unit_price' => Money::ofCents($line->unit_price_cents, $this->currency)->format(),
            ])->all()),
        ];
    }
}
