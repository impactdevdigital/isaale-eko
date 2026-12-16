<?php

return [

    'currency' => env('SHOP_CURRENCY', 'CAD'),

    'timezone' => env('SHOP_TIMEZONE', 'America/Moncton'),

    'pickup' => [
        'location' => 'Saint John, NB, Canada',
        // Shown in order emails, linked to Google Maps.
        'address' => '333 Main St, Saint John, NB E2K 1J1',
        // The store's own listing, the same one the site header links to.
        'map_url' => 'https://www.google.com/maps/place/%C3%8Csal%C3%A8%C3%A8+%C3%88k%C3%B2/@45.2753734,-66.0789801,17z/data=!3m1!4b1!4m6!3m5!1s0x4ca7b34f93111275:0xf3bb0621841cf6d5!8m2!3d45.2753734!4d-66.0789801!16s%2Fg%2F11vx3g_llm',

        // Customers pick a window of this many hours; capacity is per window.
        'window_hours' => 2,
        'window_capacity' => (int) env('SHOP_PICKUP_WINDOW_CAPACITY', 20),
    ],

    'delivery' => [
        // Fallback for the Delivery switch in Admin > Payment Methods (off for launch).
        'enabled' => (bool) env('SHOP_DELIVERY_ENABLED', false),

        'fee_cents' => (int) env('SHOP_DELIVERY_FEE_CENTS', 799),
        'free_over_cents' => (int) env('SHOP_FREE_DELIVERY_OVER_CENTS', 4000),

        // Postal code prefixes (forward sortation areas) we deliver to. "E2" covers Saint John.
        // Replace with real coverage data once the delivery radius is mapped.
        'postal_prefixes' => array_filter(explode(',', env('SHOP_DELIVERY_POSTAL_PREFIXES', 'E2'))),
    ],

    // WhatsApp community group invite link for the Community Hub page; empty until the client shares it.
    'whatsapp_community_url' => env('SHOP_WHATSAPP_COMMUNITY_URL'),

    'verification' => [
        'code_ttl_minutes' => 10,
        'resend_after_seconds' => 30,
        'max_attempts' => 5,
    ],

];
