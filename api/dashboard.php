<?php
ini_set('session.cookie_httponly', 1);
session_start();

require_once __DIR__ . '/_headers.php';

header('Content-Type: application/json'); 
exit;
