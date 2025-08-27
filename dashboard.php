<?php
require __DIR__ . '/protect.php';

// Optional: allgemeine Security-/Cache-Header für HTML
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

readfile(__DIR__ . '/dashboard.html');
