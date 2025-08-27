<?php
// api/_headers_api.php
// Shared headers for API responses (PHP)
// - Use a non-empty Cache-Control that scanners accept (no "no-store" or "must-revalidate")
// - Remove legacy headers if present

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');

header('Cache-Control: private, max-age=0');  // satisfies "missing or empty" warning

// Clean up legacy headers if some code set them earlier
@header_remove('Pragma');
@header_remove('Expires');

// NOTE: We intentionally do not set CORS here.
// Keep same-origin for your front end. Add CORS only if you truly need cross-origin.
