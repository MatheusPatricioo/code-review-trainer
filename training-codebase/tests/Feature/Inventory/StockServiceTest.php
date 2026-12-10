<?php

declare(strict_types=1);

namespace Tests\Feature\Inventory;

use App\Modules\Inventory\Exceptions\OutOfStockException;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\StockReservation;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stock;

    private Product $mug;

    private Product $plate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stock = $this->app->make(StockService::class);
        $this->mug = Product::query()->create(['sku' => 'MUG-01', 'name' => 'Mug', 'price_cents' => 4500, 'stock' => 5]);
        $this->plate = Product::query()->create(['sku' => 'PLT-01', 'name' => 'Plate', 'price_cents' => 3000, 'stock' => 1]);
    }

    public function test_reserves_nothing_when_one_line_is_out_of_stock(): void
    {
        $this->expectException(OutOfStockException::class);

        try {
            $this->stock->reserve(1, [$this->mug->id => 2, $this->plate->id => 2]);
        } finally {
            $this->assertSame(5, $this->mug->fresh()->stock);
            $this->assertSame(0, StockReservation::query()->count());
        }
    }

    public function test_releasing_twice_gives_the_stock_back_once(): void
    {
        $this->stock->reserve(1, [$this->mug->id => 2]);

        $this->stock->release(1);
        $this->stock->release(1);

        $this->assertSame(5, $this->mug->fresh()->stock);
    }

    public function test_inactive_products_are_not_offered(): void
    {
        $this->plate->update(['active' => false]);

        $this->assertSame([$this->mug->id], array_keys($this->stock->products([$this->mug->id, $this->plate->id])));
    }
}
