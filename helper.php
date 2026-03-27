<?php

// Secure OTP generation
function generateOTP(int $length = 6): string {
    $min = pow(10, $length - 1);
    $max = pow(10, $length) - 1;
    return (string) random_int($min, $max);
}

// Email validation
function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Contact number validation (10–15 digits)
function validateContact(string $contact): bool {
    return preg_match('/^[0-9]{10,15}$/', $contact) === 1;
}

// Allowed file types
function allowedFile(string $filename, string $type): bool {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    $allowed = [
        'resume' => ['pdf', 'doc', 'docx'],
        'photo'  => ['jpg', 'jpeg', 'png']
    ];

    return isset($allowed[$type]) && in_array($ext, $allowed[$type], true);
}

// File size validation
function validateFileSize(int $size, string $type): bool {
    $limits = [
        'resume' => 2 * 1024 * 1024, // 2MB
        'photo'  => 1 * 1024 * 1024  // 1MB
    ];

    return isset($limits[$type]) && $size <= $limits[$type];
}

// Safe filename
function safeFileName(string $filename): string {
    $filename = strtolower($filename);
    $filename = preg_replace('/[^a-z0-9\._-]/', '_', $filename);
    return time() . '_' . $filename;
}

?>
