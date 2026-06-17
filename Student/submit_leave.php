<?php
ob_start(); // Start output buffering
header('Content-Type: application/json; charset=utf-8');
session_start();

// Check if student is logged in
if (empty($_SESSION['username'])) {
    echo json_encode(['ok' => false, 'error' => 'unauthenticated', 'message' => 'You must log in first']);
    exit();
}

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';

// Database connection
$host = 'localhost';
$dbname = 'gatepass';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    echo json_encode(['ok' => false, 'error' => 'db_connection', 'message' => $conn->connect_error]);
    exit();
}

// Get POST data safely (only fields from your form)
$enrollment_no  = $_SESSION['username'];
$reason         = trim($_POST['reason'] ?? '');
$location       = trim($_POST['location'] ?? '');
$leaving_date   = $_POST['leaving_date'] ?? '';
$returning_date = $_POST['returning_date'] ?? '';
$leaving_time   = $_POST['leaving_time'] ?? '';
$returning_time = $_POST['returning_time'] ?? '';

// ⚙️ Removed unnecessary checks for fields not in form

// Insert leave request into DB
$sql = "INSERT INTO leave_requests 
        (Enrollment_No, Reason, Location, Leaving_Date, Returning_Date, Leaving_Time, Returning_Time, status , parent_Status)
        VALUES (?, ?, ?, NULLIF(?,''), NULLIF(?,''), NULLIF(?,''), NULLIF(?,''), 'Pending', 'Pending')";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['ok' => false, 'error' => 'prepare_failed', 'message' => $conn->error]);
    exit();
}

$stmt->bind_param(
    'sssssss',
    $enrollment_no,
    $reason,
    $location,
    $leaving_date,
    $returning_date,
    $leaving_time,
    $returning_time
);

if (!$stmt->execute()) {
    echo json_encode(['ok' => false, 'error' => 'execute_failed', 'message' => $stmt->error]);
    exit();
}
$stmt->close();

// Fetch parent email
$sql = "SELECT P_email_id, P_Full_Name, Student_Name FROM s_db WHERE Enrollment_No = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $enrollment_no);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $res->num_rows === 1) {
    $student = $res->fetch_assoc();
    $parent_email = $student['P_email_id'];
    $parent_name  = $student['P_Full_Name'];
    $student_name = $student['Student_Name'];
} else {
    $parent_email = null;
}
$stmt->close();
$conn->close();

// Prepare email sending
$mail_status = [];
if ($parent_email) {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'jaspreetsingh88995@gmail.com'; // Replace with your Gmail
        $mail->Password   = 'hboz ntxk cwwt qxjn'; // Use your App Password here
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('jaspreetsingh88995@gmail.com', 'Gatepass System');
        $mail->addAddress($parent_email, $parent_name);

        $mail->isHTML(true);
        $mail->Subject = 'Leave Request Notification';
        $dashboard_link = "http://localhost/gatepass/parent/parent_dashboard.php?parent_email=" . urlencode($parent_email);

        // ✅ Convert date to normal format and time to 12-hour format (AM/PM)
        $leaving_date_12hr   = date("d M Y", strtotime($leaving_date));
        $returning_date_12hr = date("d M Y", strtotime($returning_date));

        $leaving_time_12hr   = !empty($leaving_time) ? date("h:i A", strtotime($leaving_time)) : "N/A";
        $returning_time_12hr = !empty($returning_time) ? date("h:i A", strtotime($returning_time)) : "N/A";

        // ✅ Updated email body
        $mail->Body = "
        <h2>New Leave Request Submitted</h2>
        <p>Dear {$parent_name},</p>
        <p>Student <strong>{$student_name}</strong> has submitted a leave request.</p>
        <p><strong>Reason:</strong> {$reason}</p>
        <p><strong>Location:</strong> {$location}</p>
        <p><strong>Leaving Date:</strong> {$leaving_date_12hr}</p>
        <p><strong>Returning Date:</strong> {$returning_date_12hr}</p>
        <p><strong>Leaving Time:</strong> {$leaving_time_12hr}</p>
        <p><strong>Returning Time:</strong> {$returning_time_12hr}</p>
        <p>Please review and approve the request.</p>

        <table role='presentation' border='0' cellspacing='0' cellpadding='0' style='margin:20px 0;'>
            <tr>
            <td align='center' bgcolor='#28a745' style='border-radius:5px;'>
                <a href='{$dashboard_link}' 
                target='_blank' 
                style='font-size:16px; font-family:Arial,sans-serif; color:#ffffff; text-decoration:none; padding:12px 25px; display:inline-block;'>
                ✅ Go to Parent Dashboard
                </a>
            </td>
            </tr>
        </table>

        <p>Regards,<br>Gatepass System</p>
        ";

        $mail->send();
        $mail_status[$parent_email] = ['ok' => true];
    } catch (Exception $e) {
        $mail_status[$parent_email] = ['ok' => false, 'error' => $mail->ErrorInfo];
    }
} else {
    $mail_status['note'] = 'Parent email not found';
}

// Return JSON response
echo json_encode([
    'ok' => true,
    'message' => 'Leave request submitted successfully',
    'mail' => ['status' => $mail_status]
]);
exit();
?>
