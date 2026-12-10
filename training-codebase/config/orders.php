<?php

declare(strict_types=1);

return [
    // Orders at or above this subtotal (in cents) ship for free.
    'free_shipping_from_cents' => 30000,
    'shipping_cents' => 2500,
    // A customer may cancel a paid order within this many hours.
    'cancellation_window_hours' => 24,
    'max_lines_per_order' => 50,
];
