<?php
// api/_headers.php
// SECURITY
header('X-Content-Type-Options: nosniff');                 // Security: nosniff
header('Referrer-Policy: strict-origin-when-cross-origin'); // Privacy
header('Permissions-Policy: geolocation=(), microphone=()'); // Hardening
header('X-Frame-Options: DENY');                           // Clickjacking

// CACHE: APIs sollen nicht gecacht werden
header('Cache-Control: no-store'); // (kein must-revalidate, kein pragma/expires)
