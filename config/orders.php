<?php

return [
    'reservation_hours' => max(1, min(720, (int) env('ORDER_STOCK_RESERVATION_HOURS', 72))),
    'guest_access_minutes' => 30,
];
