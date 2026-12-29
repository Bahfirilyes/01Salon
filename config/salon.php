<?php

/*
 * 01Salon : file d'attente et prise de rendez-vous pour salons de coiffure.
 * Les réglages modifiables dans l'admin central (table settings) sont appliqués par-dessus (App\Support\Settings).
 */
return [
    'vendor_name' => '01Consulting',
    'vendor_url' => env('SALON_VENDOR_URL', 'https://01consulting.eu/dz'),
    'vendor_whatsapp' => env('SALON_VENDOR_WHATSAPP', '213699082386'),

    'registration' => (bool) env('SALON_REGISTRATION', true),
    'trial_days' => (int) env('SALON_TRIAL_DAYS', 14),
    'trial_plan' => 'pro',
    'expiring_days' => 7,

    // 01Fidélité : liaison de la carte de fidélité (tampon automatique à chaque passage, QR commun)
    'fidelite_url' => rtrim((string) env('FIDELITE_URL', 'http://127.0.0.1:8001'), '/'),

    /*
     * Formules, prix en DA par an (décision du 29/12/2026). Packs avec 01Fidélité : Essentiel 7 500 DA, Pro 9 900 DA.
     * max_staff : nombre de coiffeurs (null = illimité) ; fidelite : liaison 01Fidélité (incluse dans les deux formules :
     * celui qui a aussi 01Fidélité a toujours la liaison) ; branding : mention 01Salon en bas des pages client.
     */
    'plans' => [
        'essentiel' => [
            'name' => 'Essentiel',
            'price' => 5900,
            'max_staff' => 2,
            'fidelite' => true,
            'branding' => true,
        ],
        'pro' => [
            'name' => 'Pro',
            'price' => 7500,
            'max_staff' => null,
            'fidelite' => true,
            'branding' => false,
        ],
    ],

    // file d'attente
    'queue' => [
        'avg_minutes' => 20,      // durée moyenne d'un client (estimation de l'attente)
        'notify_before' => 2,     // prévenir le client quand il reste N personnes devant lui
        'max_waiting' => 30,      // tickets en ligne en attente au maximum
    ],

    // rendez-vous
    'booking' => [
        'slot_minutes' => 15,     // pas des créneaux proposés
        'days_ahead' => 14,       // réservation possible jusqu'à N jours
        'min_notice' => 60,       // délai minimum avant un rendez-vous (minutes)
        'remind_before' => 120,   // rappel N minutes avant
    ],

    // horaires par défaut (0 = dimanche … 6 = samedi), modifiables par le salon
    'default_hours' => [
        '0' => [['09:00', '19:00']],
        '1' => [['09:00', '19:00']],
        '2' => [['09:00', '19:00']],
        '3' => [['09:00', '19:00']],
        '4' => [['09:00', '19:00']],
        '5' => [['14:00', '20:00']],
        '6' => [['09:00', '19:00']],
    ],

    'colors' => ['#0b1f3a', '#008cd9', '#7c3aed', '#be185d', '#b45309', '#047857', '#111827'],

    'push' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:contact@01consulting.eu'),
        'force_ipv4' => (bool) env('PUSH_FORCE_IPV4', false),
    ],
];
