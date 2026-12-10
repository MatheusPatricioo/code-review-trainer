<x-mail::message>
# Thank you, {{ $customer->name }}!

We received your order #{{ $order->id }}. Total: **{{ $total }}**.

You will get another e-mail as soon as the payment is confirmed.
</x-mail::message>
