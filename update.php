<?php
require 'db.php';
require 'token.php';
require 'helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['status'=>0,'message'=>'Invalid request']));
}

/* Get token from Authorization header */
$headers = getallheaders();
$auth = $headers['Authorization'] ?? '';
if (!$auth || !preg_match('/Bearer\s(\S+)/', $auth, $matches)) {
    die(json_encode(['status'=>0,'message'=>'Authorization token required']));
}

$token = $matches[1];
$user_id = verifyToken($token);
if (!$user_id) die(json_encode(['status'=>0,'message'=>'Invalid or expired token']));

/* Collect fields to update */
$fields = [
    'first_name', 'last_name', 'contact', 'graduation_year', 'gender',
    'experience_years', 'current_employer', 'current_ctc', 'expected_ctc',
    'notice_period', 'skills', 'vacancy_source', 'current_location', 'preferred_location'
];

$updates = [];
$params = [];

foreach ($fields as $field) {
    if (isset($_POST[$field])) {
        $updates[] = "$field=?";
        $params[] = trim($_POST[$field]);
    }
}

/* File updates */
if (isset($_FILES['resume'])) {
    if (!allowedFile($_FILES['resume']['name'], 'resume') || !validateFileSize($_FILES['resume']['size'], 'resume')) {
        die(json_encode(['status'=>0,'message'=>'Invalid resume']));
    }
    $resume_name = safeFileName($_FILES['resume']['name']);
    $resume_path = "uploads/resumes/".$resume_name;
    move_uploaded_file($_FILES['resume']['tmp_name'], $resume_path);
    $updates[] = "resume=?";
    $params[] = $resume_path;
}

if (isset($_FILES['photo'])) {
    if (!allowedFile($_FILES['photo']['name'], 'photo') || !validateFileSize($_FILES['photo']['size'], 'photo')) {
        die(json_encode(['status'=>0,'message'=>'Invalid photo']));
    }
    $photo_name = safeFileName($_FILES['photo']['name']);
    $photo_path = "uploads/photos/".$photo_name;
    move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path);
    $updates[] = "photo=?";
    $params[] = $photo_path;
}

if (empty($updates)) die(json_encode(['status'=>0,'message'=>'No fields to update']));

$params[] = $user_id;
$sql = "UPDATE applicants SET ".implode(', ',$updates)." WHERE id=?";
$pdo->prepare($sql)->execute($params);

echo json_encode(['status'=>1,'message'=>'Profile updated successfully']);
?>
