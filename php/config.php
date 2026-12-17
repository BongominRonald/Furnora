<?php
/**
 * Furnora - Furniture Website Template
 * Form configuration.
 *
 * Edit the values below to connect the contact, newsletter and checkout
 * forms to your own mailbox. No other file needs to be changed.
 *
 * Tip: copy this file to "config.local.php" and edit that copy instead if
 * you want to keep your credentials out of version control. The local file
 * is merged over this one and is ignored by git.
 */

return [
    'site_name'       => 'Furnora',
    'recipient_email' => 'info@example.com',
    'from_email'      => 'no-reply@example.com',
    'from_name'       => 'Furnora Website',

    // "mail" uses PHP's built-in mail() function. "smtp" uses the SMTP
    // settings below and works with Gmail, Outlook, Mailgun, SendGrid, etc.
    'mail_method'     => 'mail',

    'smtp' => [
        'host'       => 'smtp.example.com',
        'port'       => 587,
        'encryption' => 'tls', // "tls" (STARTTLS), "ssl" or "none".
        'username'   => '',
        'password'   => '',
        'timeout'    => 15,
    ],

    // Newsletter subscribers are appended to this CSV file (server side).
    'newsletter_store' => __DIR__ . '/../data/newsletter-subscribers.csv',

    // Basic abuse protection: max submissions per session within the window.
    'rate_limit' => [
        'max'    => 5,
        'window' => 300,
    ],
];
