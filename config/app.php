<?php
/**
 * Application settings (non-secret).
 */
return [
    // Set to true ONLY on a developer machine. When false, errors are logged
    // to storage/logs and visitors see a generic message.
    'debug' => false,

    // Session timing (seconds) - same values as the original system.
    'session_idle_timeout'   => 600,   // 10 minutes of inactivity
    'session_closed_timeout' => 300,   // 5 minutes after the website is closed

    // A session never lives longer than this, even if the user stays active (8 hours).
    'session_absolute_timeout' => 28800,

    // Login throttling: lock a username/IP pair after N failures within the window.
    'login_max_attempts' => 5,
    'login_window'       => 900,       // 15 minutes

    // Upload limits (bytes).
    'photo_max_bytes'    => 5 * 1024 * 1024,
    'document_max_bytes' => 10 * 1024 * 1024,
];
