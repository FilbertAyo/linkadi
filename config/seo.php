<?php

return [
    'name' => 'Linkadi',
    'title' => 'Linkadi | Digital Event Invitations, RSVP & Guest Management',
    'motto' => 'You Celebrate. We Connect',
    'tagline' => 'Digital event invitations & guest management',
    'description' => 'Linkadi is Tanzania\'s digital event platform. We create and manage online invitations, RSVP tracking, and guest lists for weddings, celebrations, and corporate events. NFC digital cards are also available.',
    'email' => env('MAIL_INFO_FROM_ADDRESS', 'info@linkadi.co.tz'),
    'phone' => '+255755237692',
    'locale' => 'en_US',
    'logo' => 'images/icon-dark.png',
    'og_image' => 'images/og-image.png',
    // Bump when og-image.png changes so WhatsApp/Facebook refetch the preview.
    'og_image_version' => '2',
    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION', 'GSd1deWqqye7uCziR_zFhccch-MdNWIs7HDZCnd7vGY'),
    'same_as' => [
        'https://www.instagram.com/linkadi_tz',
        'https://wa.me/255755237692',
    ],
];
