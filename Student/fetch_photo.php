<?php
$host = 'localhost';
$dbname = 'gatepass';
$username = 'root';
$password = '';
$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$enroll = isset($_SESSION['username']) ? trim($_SESSION['username']) : '';
$photoPath = '';

if (!empty($enroll)) {
    $stmt = $conn->prepare("SELECT Photo_Path FROM s_db WHERE Enrollment_No = ? LIMIT 1");
    $stmt->bind_param('s', $enroll);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $photoPath = $row['Photo_Path'];

        // Convert GitHub blob → raw link
        if (strpos($photoPath, 'github.com') !== false) {
            $photoPath = str_replace('github.com', 'raw.githubusercontent.com', $photoPath);
            $photoPath = str_replace('/blob/', '/', $photoPath);
        }
    }
    $stmt->close();
}
//$conn->close();

// Output the HTML image element directly
if (!empty($photoPath)) {
    echo '<img src="' . htmlspecialchars($photoPath) . '" alt="Student Photo" class="img-fluid rounded-circle mb-3" width="150">';
} else {
    echo '<p>No photo available</p>';
}
?>
