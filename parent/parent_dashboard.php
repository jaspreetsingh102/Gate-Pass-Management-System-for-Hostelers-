<?php
// ---------------------------------------------------------
//  Disable Cache
// ---------------------------------------------------------
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// ---------------------------------------------------------
//  Database Connection
// ---------------------------------------------------------
$conn = new mysqli("localhost", "root", "", "gatepass");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ---------------------------------------------------------
//  AJAX CALL → UPDATE PARENT STATUS
// ---------------------------------------------------------
if (isset($_POST['action'])) {

    $status = ($_POST['action'] === "approved") ? "Approved" : "Rejected";

    $enrollment = $_POST['enrollment_no'];
    $leave_date = $_POST['leaving_date'];
    $leave_time = $_POST['leaving_time'];

    $sql = $conn->prepare("
        UPDATE leave_requests
        SET Parent_Status = ?
        WHERE Enrollment_No = ?
        AND Leaving_Date = ?
        AND Leaving_Time = ?
    ");

    $sql->bind_param("ssss", $status, $enrollment, $leave_date, $leave_time);

    if ($sql->execute()) {
        echo json_encode(["success" => true, "status" => $status]);
    } else {
        echo json_encode(["success" => false, "error" => $sql->error]);
    }
    exit();
}

// ---------------------------------------------------------
//  AJAX CALL → FETCH LATEST REQUEST
// ---------------------------------------------------------
if (isset($_GET['ajax'])) {

    $parent_email = $_GET['parent_email'];

    $stmt = $conn->prepare("
        SELECT lr.*, s.Student_Name
        FROM leave_requests lr
        JOIN s_db s ON lr.Enrollment_No = s.Enrollment_No
        WHERE s.P_email_id = ?
        ORDER BY lr.id DESC
        LIMIT 1
    ");

    $stmt->bind_param("s", $parent_email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        echo json_encode(["error" => "No record found"]);
        exit();
    }

    $row = $result->fetch_assoc();

    $response = [
    "Enrollment_No" => $row["Enrollment_No"],
    "Student_Name" => $row["Student_Name"],
    "Reason" => $row["Reason"],
    "Location" => $row["Location"],
    
    // Formatted values
    "Leaving_Date" => date("d M Y", strtotime($row["Leaving_Date"])),
    "Returning_Date" => date("d M Y", strtotime($row["Returning_Date"])),
    "Leaving_Time" => date("h:i A", strtotime($row["Leaving_Time"])),
    "Returning_Time" => date("h:i A", strtotime($row["Returning_Time"])),

    // RAW values
    "rawLeavingDate" => $row["Leaving_Date"],
    "rawReturningDate" => $row["Returning_Date"],
    "rawLeavingTime" => $row["Leaving_Time"],
    "rawReturningTime" => $row["Returning_Time"],

    "Parent_Status" => $row["Parent_Status"]
];

echo json_encode($response);
exit();
}

// ---------------------------------------------------------
//  LOAD FIRST REQUEST (NON-AJAX PAGE LOAD)
// ---------------------------------------------------------
$parent_email = $_GET['parent_email'] ?? "";

$stmt = $conn->prepare("
    SELECT lr.*, s.Student_Name
    FROM leave_requests lr
    JOIN s_db s ON lr.Enrollment_No = s.Enrollment_No
    WHERE s.P_email_id = ?
    ORDER BY lr.id DESC
    LIMIT 1
");

$stmt->bind_param("s", $parent_email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("❌ No leave request found for this email.");
}

$row = $result->fetch_assoc();

// RAW values (for update query)
$raw_enrollment = $row["Enrollment_No"];
$raw_leave_date = $row["Leaving_Date"];
$raw_leave_time = $row["Leaving_Time"];

// Display values
$display = [
    "Leaving_Date"   => date("d M Y", strtotime($row["Leaving_Date"])),
    "Returning_Date" => date("d M Y", strtotime($row["Returning_Date"])),
    "Leaving_Time"   => date("h:i A", strtotime($row["Leaving_Time"])),
    "Returning_Time" => date("h:i A", strtotime($row["Returning_Time"]))
];
?>
<!DOCTYPE html>
<html>
<head>
<title>Parent Leave Approval</title>

<style>
body{
    font-family: Arial;
    background: linear-gradient(135deg,#74ebd5,#ACB6E5);
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
}
.container{
    background:#fff;
    width:420px;
    padding:25px;
    border-radius:10px;
    box-shadow:0 4px 10px rgba(0,0,0,0.2);
}
.data-box{
    background:#fafafa;
    padding:20px;
    border-radius:8px;
    margin-bottom:20px;
    border:1px solid #ddd;
}
button{
    width:130px;
    padding:10px;
    border:none;
    border-radius:5px;
    cursor:pointer;
    color:white;
    margin:5px;
    font-size:16px;
}
.approve{ background:#28a745; }
.reject{ background:#dc3545; }
</style>

</head>

<body>

<div class="container">

    <h2>Student Leave Request</h2>

    <!-- Hidden raw values for update query -->
    <input type="hidden" id="raw_enrollment" value="<?= $raw_enrollment ?>">
    <input type="hidden" id="raw_leave_date" value="<?= $raw_leave_date ?>">
    <input type="hidden" id="raw_leave_time" value="<?= $raw_leave_time ?>">
    <input type="hidden" id="parent_email" value="<?= $parent_email ?>">

    <div id="data-box" class="data-box">
        <p><strong>Enrollment:</strong> <?= $raw_enrollment ?></p>
        <p><strong>Name:</strong> <?= $row["Student_Name"] ?></p>
        <p><strong>Reason:</strong> <?= $row["Reason"] ?></p>
        <p><strong>Location:</strong> <?= $row["Location"] ?></p>
        <p><strong>Leaving Date:</strong> <?= $display["Leaving_Date"] ?></p>
        <p><strong>Returning Date:</strong> <?= $display["Returning_Date"] ?></p>
        <p><strong>Leaving Time:</strong> <?= $display["Leaving_Time"] ?></p>
        <p><strong>Returning Time:</strong> <?= $display["Returning_Time"] ?></p>
        <p><strong>Parent Status:</strong>
            <span style="color:<?= 
                ($row["Parent_Status"]=="Approved"?"green":
                ($row["Parent_Status"]=="Rejected"?"red":"blue")) ?>">
                <?= ucfirst($row["Parent_Status"]) ?>
            </span>
        </p>
    </div>

    <button class="approve" onclick="updateStatus('approved')">Approve</button>
    <button class="reject" onclick="updateStatus('rejected')">Reject</button>

</div>

<script>

// ----------------------------
//  UPDATE STATUS
// ----------------------------
function updateStatus(action){

    let fd = new FormData();
    fd.append("action", action);
    fd.append("enrollment_no", document.getElementById("raw_enrollment").value);
    fd.append("leaving_date", document.getElementById("raw_leave_date").value);
    fd.append("leaving_time", document.getElementById("raw_leave_time").value);

    fetch("", {method:"POST", body:fd})
    .then(r => r.json())
    .then(res => {
        if(res.success){
            alert("Status updated: " + res.status);
            loadLatest();
        } else {
            alert("Error: " + res.error);
        }
    });
}

// ----------------------------
//  AUTO REFRESH DATA
// ----------------------------
function loadLatest(){

    let email = document.getElementById("parent_email").value;

    fetch("?ajax=1&parent_email=" + email)
    .then(r => r.json())
    .then(data => {

        if(data.error) return;

        document.getElementById("data-box").innerHTML = `
            <p><strong>Enrollment:</strong> ${data.Enrollment_No}</p>
            <p><strong>Name:</strong> ${data.Student_Name}</p>
            <p><strong>Reason:</strong> ${data.Reason}</p>
            <p><strong>Location:</strong> ${data.Location}</p>
            <p><strong>Leaving Date:</strong> ${data.Leaving_Date}</p>
            <p><strong>Returning Date:</strong> ${data.Returning_Date}</p>
            <p><strong>Leaving Time:</strong> ${data.Leaving_Time}</p>
            <p><strong>Returning Time:</strong> ${data.Returning_Time}</p>
            <p><strong>Parent Status:</strong>
                <span style="color:${
                    data.Parent_Status=="Approved"?"green":
                    data.Parent_Status=="Rejected"?"red":"blue"
                }">
                    ${data.Parent_Status}
                </span>
            </p>
        `;

        // Update raw values again
        document.getElementById("raw_enrollment").value = data.Enrollment_No;
        document.getElementById("raw_leave_date").value = data.rawLeavingDate ?? data.Leaving_Date;
        document.getElementById("raw_leave_time").value = data.rawLeavingTime ?? data.Leaving_Time;

    });
}

setInterval(loadLatest, 5000);
</script>

</body>
</html>
