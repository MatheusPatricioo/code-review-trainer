<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Orders\Actions\CancelOrder;
use App\Modules\Orders\Actions\ListCustomerOrders;
use App\Modules\Orders\Actions\PlaceOrder;
use App\Modules\Orders\Http\Requests\PlaceOrderRequest;
use App\Modules\Orders\Http\Requests\ViewOrderRequest;
use App\Modules\Orders\Http\Resources\OrderResource;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrderController
{
    public function index(Request $request, ListCustomerOrders $listOrders): AnonymousResourceCollection
    {
        return OrderResource::collection($listOrders->execute($request->user()->id));
    }

    public function store(PlaceOrderRequest $request, PlaceOrder $placeOrder): OrderResource
    {
        return new OrderResource($placeOrder->execute($request->toData())->load('lines'));
    }

    public function show(ViewOrderRequest $request, Order $order): OrderResource
    {
        return new OrderResource($order->load('lines'));
    }

    public function cancel(ViewOrderRequest $request, Order $order, CancelOrder $cancelOrder): OrderResource
    {
        return new OrderResource($cancelOrder->execute($order));
    }
}
