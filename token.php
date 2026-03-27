<?php
require 'db.php';

define('SECRET_KEY', 'your_secret_key_here'); // Replace with strong key

// Generate JWT token
function generateToken($user_id) {
    $header = json_encode(['typ'=>'JWT','alg'=>'HS256']);
    $payload = json_encode([
        'user_id'=>$user_id,
        'iat'=>time(),
        'exp'=>time()+3600 // token valid for 1 hour
    ]);

    $base64UrlHeader  = str_replace(['+','/','='], ['-','_',''], base64_encode($header));
    $base64UrlPayload = str_replace(['+','/','='], ['-','_',''], base64_encode($payload));
    $signature = hash_hmac('sha256', $base64UrlHeader.".".$base64UrlPayload, SECRET_KEY, true);
    $base64UrlSignature = str_replace(['+','/','='], ['-','_',''], base64_encode($signature));

    return $base64UrlHeader.".".$base64UrlPayload.".".$base64UrlSignature;
}

// Verify JWT token
function verifyToken($token) {
    $parts = explode('.', $token);
    if(count($parts) !== 3) return false;

    list($header, $payload, $signature) = $parts;
    $verify_signature = hash_hmac('sha256', $header.".".$payload, SECRET_KEY, true);
    $base64UrlSignature = str_replace(['+','/','='], ['-','_',''], base64_encode($verify_signature));

    if ($base64UrlSignature !== $signature) return false;

    $payload_decoded = json_decode(base64_decode($payload), true);
    if ($payload_decoded['exp'] < time()) return false;

    return $payload_decoded['user_id'];
}
?>
