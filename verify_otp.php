<?php
require 'db.php';
require 'token.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['status'=>0,'message'=>'Invalid request']));
}

$email = strtolower(trim($_POST['email'] ?? ''));
$otp   = trim($_POST['otp'] ?? '');

if ($email === '' || $otp === '') {
    die(json_encode(['status'=>0,'message'=>'Email and OTP required']));
}

$stmt = $pdo->prepare("SELECT id FROM applicants WHERE email=? AND otp=? AND otp_verified=0");
$stmt->execute([$email,$otp]);

if ($stmt->rowCount() === 1) {
    $applicant = $stmt->fetch();
    $pdo->prepare("UPDATE applicants SET otp_verified=1 WHERE email=?")->execute([$email]);

    $token = generateToken($applicant['id']);

    echo json_encode([
        'status'=>1,
        'message'=>'OTP verified successfully',
        'token'=>$token
    ]);
} else {
    echo json_encode(['status'=>0,'message'=>'Invalid or expired OTP']);
}
?>
