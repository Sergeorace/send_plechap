<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Authentification Pléchap (CPT)
    |--------------------------------------------------------------------------
    */

    'otp' => [
        'ttl_minutes' => 10,
        'max_attempts' => 5,
        'resend_cooldown_seconds' => 60,
        'length' => 6,
    ],

    'tokens' => [
        'access_ttl_minutes' => 15,   // RF-CPT-09 : accès court
        'refresh_ttl_days' => 30,     // renouvellement rotatif
    ],

    'courier' => [
        'required_documents' => ['id_card', 'selfie', 'license', 'vehicle_registration'],
    ],

    'delivery' => [
        'default_fee_xof' => 1000,   // tarif de repli hors grille de zones
        'geofence_radius_meters' => 150, // RF-CNF-03
        'offer_timeout_seconds' => 60,  // RF-LIV-05
        'initial_search_radius_km' => 2,
        'attribution_weights' => [
            'proximity' => 0.45,
            'rating' => 0.25,
            'acceptance_rate' => 0.20,
            'low_load' => 0.10,
        ],
    ],

    'merchant' => [
        'confirm_timeout_minutes' => 30, // délai de confirmation commande
    ],

    'sms' => [
        // sms, log (dev), twilio, orange_sms, moov_sms
        'driver' => env('SMS_DRIVER', 'log'),
    ],

    'payments' => [
        // Agrégateurs : tmoney, flooz, stripe, manual (sandbox)
        'default_driver' => env('PAYMENT_DRIVER', 'manual'),
        'webhook_tolerance_seconds' => 300,
    ],

    'commission' => [
        'default_rate' => env('COMMISSION_DEFAULT_RATE', 10), // % — offre gratuite majorée via plan
    ],
];
