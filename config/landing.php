<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Landing Page Copy
    |--------------------------------------------------------------------------
    |
    | Centralized editorial copy for the Alexa landing page.
    | Catalog-derived values (counts, ml ranges, prices) are computed dynamically.
    |
    */

    'announcement' => [
        'newCollection' => 'New: Alexa Hydration Collection',
    ],

    'hero' => [
        'topLeft' => 'Designed to go wherever the day takes you.',
        'bottomRight' => "HYDRATION\nCOLLECTION\n2026",
        'primaryCta' => 'SHOP THE COLLECTION',
        'secondaryCta' => 'EXPLORE NEW IN',
    ],

    'series' => [
        [
            'slug' => 'alexa-core',
            'title' => 'Alexa Core',
            'description' => 'Clean silhouette for desk and daily commute.',
            'cta' => 'SHOP CORE',
            'image' => 'images/products/core-forma-midnight.png',
            'alt' => 'Alexa Core stainless steel bottle in Midnight',
        ],
        [
            'slug' => 'alexa-active',
            'title' => 'Alexa Active',
            'description' => 'Sport spout and carry handle, built to move.',
            'cta' => 'SHOP ACTIVE',
            'image' => 'images/products/active-flow-eclipse.png',
            'alt' => 'Alexa Active stainless steel bottle in Eclipse',
        ],
        [
            'slug' => 'alexa-trek',
            'title' => 'Alexa Trek',
            'description' => 'Wide, generous capacity for longer days.',
            'cta' => 'SHOP TREK',
            'image' => 'images/products/trek-rover-steel.png',
            'alt' => 'Alexa Trek stainless steel bottle in Steel',
        ],
    ],

    'palette' => [
        'label' => 'THE PALETTE',
        'heading' => "Color,\nquietly.",
        'body' => 'Muted tones chosen to sit quietly alongside everything you carry, from desk to trail.',
        'cta' => 'EXPLORE THE COLORS',
        'image' => 'images/assets/palette-green.jpg',
        'alt' => 'Hand holding a matte green insulated stainless steel bottle near foliage',
    ],

    'service' => [
        'madeToLastTitle' => 'Made to last',
        'madeToLastBody' => '18/8 stainless steel, inside and out.',
    ],

    'featured' => [
        'heading' => 'Best of Alexa',
        'productSlugs' => ['alexa-forma', 'alexa-sora', 'alexa-flow', 'alexa-rover'],
    ],

    'lookbook' => [
        'label' => 'LOOKBOOK',
        'heading' => "Daily\ncarry.",
        'body' => 'From the first walk of the morning to the last stop of the day. Everyday moments, with a bottle always within reach.',
        'plates' => [
            [
                'number' => '01',
                'caption' => 'SHARED ON THE WAY',
                'image' => 'images/assets/pexels-ketut-subiyanto-5038815.jpg',
                'alt' => 'Two people passing a blue insulated bottle in tall grass',
                'objectPosition' => '50% 50%',
                'speed' => '0.06',
                'class' => 'lg-a',
            ],
            [
                'number' => '02',
                'caption' => 'TRAIL BREAK',
                'image' => 'images/assets/pexels-pnw-prod-7624915.jpg',
                'alt' => 'Hiker pausing on a trail with an insulated bottle',
                'objectPosition' => '50% 40%',
                'speed' => '0.13',
                'class' => 'lg-b',
            ],
            [
                'number' => '03',
                'caption' => 'BACK AT HOME',
                'image' => 'images/assets/lookbook-03.jpg',
                'alt' => 'Matte green insulated bottle held indoors',
                'objectPosition' => '50% 50%',
                'speed' => '0.03',
                'class' => 'lg-c',
            ],
        ],
    ],

    'material' => [
        'label' => 'THE MATERIAL',
        'heading' => "One material,\ndone well.",
        'body' => 'Food-grade stainless steel inside and out. Pure taste, no flavor retention, no unwanted condensation.',
        // VERIFY: applies to all models
        'specs' => [
            ['term' => 'Body', 'value' => '18/8 stainless steel'],
            ['term' => 'Insulation', 'value' => 'Double-wall vacuum'],
            ['term' => 'Lid', 'value' => 'Leak-proof'],
        ],
        'image' => 'images/assets/pexels-cottonbro-9943324.jpg',
        'alt' => 'Clean water pouring beside the neck of a stainless steel bottle',
    ],

    'story' => [
        'label' => 'DESIGN PHILOSOPHY',
        'heading' => "Refined for\neffortless living.",
        'body' => 'Good design is quiet. It doesn\'t ask for attention, it fits naturally into your day. Precise proportions, resilient materials and thoughtful details, so you can focus on what matters.',
        'image' => 'images/assets/philosophy-court.jpg',
        'alt' => 'White stainless steel bottle with carabiner resting on a court surface',
    ],

    'newsletter' => [
        'heading' => "First look,\nnew colors.",
        'body' => 'Be the first to see new colors and collections. Just the occasional note, nothing more.',
        'cta' => 'JOIN THE LIST',
        'placeholder' => 'you@email.com',
    ],

    'footer' => [
        'description' => 'Everyday essentials defined by simplicity, refined proportions, and understated character. Crafted for considered hydration routines.',
        'tagline' => 'Designed for considered daily routines.',
    ],
];
