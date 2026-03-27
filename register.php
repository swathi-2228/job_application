<?php
require 'db.php';
require 'helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['status'=>0,'message'=>'Invalid request']));
}

/* Create upload directories */
if (!is_dir('uploads')) mkdir('uploads', 0777, true);
if (!is_dir('uploads/resumes')) mkdir('uploads/resumes', 0777, true);
if (!is_dir('uploads/photos')) mkdir('uploads/photos', 0777, true);

/* Collect & normalize input */
$first_name         = strtolower(trim($_POST['first_name'] ?? ''));
$last_name          = strtolower(trim($_POST['last_name'] ?? ''));
$email              = strtolower(trim($_POST['email'] ?? ''));
$contact            = trim($_POST['contact'] ?? '');
$graduation_year    = $_POST['graduation_year'] ?? '';
$gender             = $_POST['gender'] ?? '';
$experience_years   = $_POST['experience_years'] ?? '';
$current_employer   = strtolower(trim($_POST['current_employer'] ?? 'na'));
$current_ctc        = $_POST['current_ctc'] ?? 0;
$expected_ctc       = $_POST['expected_ctc'] ?? 0;
$notice_period      = strtolower(trim($_POST['notice_period'] ?? 'immediate'));
$skills             = strtolower(trim($_POST['skills'] ?? ''));
$vacancy_source     = strtolower(trim($_POST['vacancy_source'] ?? ''));
$current_location   = strtolower(trim($_POST['current_location'] ?? ''));
$preferred_location = strtolower(trim($_POST['preferred_location'] ?? ''));

/* Required field validation */
$required = [
    'first_name'=>$first_name,'last_name'=>$last_name,'email'=>$email,
    'contact'=>$contact,'graduation_year'=>$graduation_year,'gender'=>$gender,
    'experience_years'=>$experience_years,'skills'=>$skills,
    'vacancy_source'=>$vacancy_source,'current_location'=>$current_location,
    'preferred_location'=>$preferred_location
];

foreach ($required as $k => $v) {
    if ($v === '' || $v === null) {
        die(json_encode(['status'=>0,'message'=>"Field '$k' is required"]));
    }
}

/* Email & contact validation */
if (!validateEmail($email)) die(json_encode(['status'=>0,'message'=>'Invalid email format']));
if (!validateContact($contact)) die(json_encode(['status'=>0,'message'=>'Invalid contact number']));

/* Duplicate check */
$check = $pdo->prepare("SELECT id FROM applicants WHERE email=? OR contact=?");
$check->execute([$email,$contact]);
if ($check->rowCount() > 0) die(json_encode(['status'=>0,'message'=>'Email or contact already registered']));

/* File validation */
if (!isset($_FILES['resume'], $_FILES['photo'])) die(json_encode(['status'=>0,'message'=>'Resume and photo required']));

if (!allowedFile($_FILES['resume']['name'], 'resume') || !validateFileSize($_FILES['resume']['size'], 'resume')) {
    die(json_encode(['status'=>0,'message'=>'Invalid resume']));
}
if (!allowedFile($_FILES['photo']['name'], 'photo') || !validateFileSize($_FILES['photo']['size'], 'photo')) {
    die(json_encode(['status'=>0,'message'=>'Invalid photo']));
}

/* Upload files */
$resume_name = safeFileName($_FILES['resume']['name']);
$photo_name  = safeFileName($_FILES['photo']['name']);

$resume_path = "uploads/resumes/".$resume_name;
$photo_path  = "uploads/photos/".$photo_name;

move_uploaded_file($_FILES['resume']['tmp_name'], $resume_path);
move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path);

/* OTP */
$otp = generateOTP();

/* Insert data */
$stmt = $pdo->prepare("
INSERT INTO applicants
(first_name,last_name,email,contact,graduation_year,gender,
experience_years,current_employer,current_ctc,expected_ctc,
notice_period,skills,vacancy_source,current_location,preferred_location,
resume,photo,otp,otp_verified)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0)
");

$stmt->execute([
    $first_name,$last_name,$email,$contact,$graduation_year,$gender,
    $experience_years,$current_employer,$current_ctc,$expected_ctc,
    $notice_period,$skills,$vacancy_source,$current_location,$preferred_location,
    $resume_path,$photo_path,$otp
]);

echo json_encode([
    'status'=>1,
    'message'=>'Registration successful. Verify OTP',
    'otp'=>$otp
]);
?>
