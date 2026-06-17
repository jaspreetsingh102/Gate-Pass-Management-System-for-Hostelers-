<?php
session_start();
include 'db_connection.php';

// ================= AUTO REFRESH REQUEST ==================
if (isset($_GET['refresh'])) {

    $rectorEmail = $_SESSION['R_Email'] ?? '';
    $rectorBlockNo = '';

    if ($rectorEmail) {
        $rectorQuery = $conn->query("SELECT Hostel_Block_No FROM r_db WHERE R_Email = '$rectorEmail'");
        if ($rectorQuery->num_rows > 0) {
            $rectorRow = $rectorQuery->fetch_assoc();
            $rectorBlockNo = $rectorRow['Hostel_Block_No'];
        }
    }

    $query = "
    SELECT lr.*, s.Student_Name, s.Hostel_Block_No, s.Hostel_Room_No, lr.Status AS LeaveStatus
    FROM leave_requests lr
    LEFT JOIN s_db s ON TRIM(LOWER(lr.Enrollment_No)) = TRIM(LOWER(s.Enrollment_No))
    WHERE s.Hostel_Block_No = '$rectorBlockNo'
    ORDER BY lr.Leaving_Date DESC";

    $result = mysqli_query($conn, $query);

    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    echo json_encode($data);
    exit;
}
// =========================================================

// Rector's email from session
$rectorEmail = $_SESSION['R_Email'] ?? '';

// Fetch Rector block number
$rectorBlockNo = '';
if ($rectorEmail) {
    $rectorQuery = $conn->query("SELECT Hostel_Block_No FROM r_db WHERE R_Email = '$rectorEmail'");
    if ($rectorQuery->num_rows > 0) {
        $rectorRow = $rectorQuery->fetch_assoc();
        $rectorBlockNo = $rectorRow['Hostel_Block_No'];
    }
}

// Fetch all leave requests for rector's block
$query = "
SELECT lr.*, s.Student_Name, s.Hostel_Block_No, s.Hostel_Room_No, lr.Status AS LeaveStatus
FROM leave_requests lr
LEFT JOIN s_db s ON TRIM(LOWER(lr.Enrollment_No)) = TRIM(LOWER(s.Enrollment_No))
WHERE s.Hostel_Block_No = '$rectorBlockNo'
ORDER BY lr.Leaving_Date DESC";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Management</title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <style>
        body {
            background: linear-gradient(to right, #141e30, #243b55);
            color: white;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }

        .container {
            margin-top: 30px;
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 12px;
        }

        table {
            color: white;
        }

        th, td {
            border: 1px solid rgba(255,255,255,0.3);
            text-align: center;
            vertical-align: middle;
            color: white;
        }

        th {
            background: rgba(255,255,255,0.2);
        }

        .btn-glow {
            background: linear-gradient(145deg, #ffffff, #e6e6e6);
            color: #1e1e2f;
            font-weight: bold;
            border: none;
            box-shadow: 0 4px 15px rgba(255,255,255,0.2);
            transition: 0.3s ease-in-out;
            border-radius: 30px;
            padding: 10px 20px;
        }

        .btn-glow:hover {
            background: #ffc107;
            color: #000;
            box-shadow: 0 0 25px #ffc107, 0 0 10px #ffc107;
            transform: scale(1.05);
        }
    </style>
</head>

<body>

<div class="container">

<?php
if (isset($_GET['room'])) {
    $pageTitle = "Room " . htmlspecialchars($_GET['room']) . " Leave Requests";
} elseif (isset($_GET['RoomDetail'])) {
    $pageTitle = "Room Detail Leave Requests";
} else {
    $pageTitle = "All Leave Requests";
}
?>

<h3 class="text-center mb-3"><?php echo $pageTitle; ?></h3>

<div style="width: 100%; display: flex; justify-content: flex-end; margin-bottom: 15px;">
    <input type="text" id="searchInput" placeholder="Search..."
    style="padding: 8px 12px; border-radius: 25px; border: none; outline: none; 
           width: 250px; color: black; box-shadow: 0 0 5px rgba(0,0,0,0.3);">
</div>

<div class="table-responsive">
<table class="table table-bordered">
    <thead>
        <tr>
            <th>Sr No</th>
            <th>Enrollment No</th>
            <th>Student Name</th>
            <th>Block</th>
            <th>Room</th>
            <th>Reason</th>
            <th>Location</th>
            <th>Leaving Date</th>
            <th>Returning Date</th>
            <th>Leaving Time</th>
            <th>Returning Time</th>
            <th>Status</th>
        </tr>
    </thead>

    <tbody id="dataTable">
        <?php 
        $srNo = 1;
        while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo $srNo++; ?></td>
                <td><?php echo htmlspecialchars($row['Enrollment_No']); ?></td>
                <td><?php echo htmlspecialchars($row['Student_Name']); ?></td>
                <td><?php echo htmlspecialchars($row['Hostel_Block_No']); ?></td>
                <td><?php echo htmlspecialchars($row['Hostel_Room_No']); ?></td>
                <td><?php echo htmlspecialchars($row['Reason']); ?></td>
                <td><?php echo htmlspecialchars($row['Location']); ?></td>
                <td><?php echo htmlspecialchars($row['Leaving_Date']); ?></td>
                <td><?php echo htmlspecialchars($row['Returning_Date']); ?></td>
                <td><?php echo date("h:i A", strtotime($row['Leaving_Time'])); ?></td>
                <td><?php echo date("h:i A", strtotime($row['Returning_Time'])); ?></td>

                <td>
                    <?php
                    $status = $row['LeaveStatus'];

                    if ($status == 'Approved') {
                        echo '<span style="color: lightgreen; font-weight:bold;">Approved</span>';
                    } elseif ($status == 'Rejected') {
                        echo '<span style="color: red; font-weight:bold;">Rejected</span>';
                    } else {
                        echo '<span style="color: yellow; font-weight:bold;">Pending</span>';
                    }
                    ?>
                </td>
            </tr>
        <?php } ?>
    </tbody>
</table>
</div>

</div>

<!-- Back button -->
<div class="back-btn" style="margin-left:10px;">
    <a href="javascript:history.back()" class="btn btn-glow mb-3">
        <i class="fas fa-arrow-left mr-2"></i> Back
    </a>
</div>

<!-- Live Search Script -->
<script>
document.getElementById('searchInput').addEventListener('keyup', function () {
    let value = this.value.toLowerCase();
    let rows = document.querySelectorAll("table tbody tr");

    rows.forEach(row => {
        let found = false;
        row.querySelectorAll("td").forEach(cell => {
            if (cell.textContent.toLowerCase().includes(value)) {
                found = true;
            }
        });
        row.style.display = found ? "" : "none";
    });
});
</script>

<!-- ====================== AUTO REFRESH (EVERY 5 SEC) ====================== -->
<script>
setInterval(() => {

    fetch("?refresh=1")
    .then(res => res.json())
    .then(data => {

        let tableBody = document.getElementById("dataTable");
        tableBody.innerHTML = "";
        let sr = 1;

        data.forEach(row => {

            let statusColor = "yellow";
            if (row.LeaveStatus === "Approved") statusColor = "lightgreen";
            if (row.LeaveStatus === "Rejected") statusColor = "red";

            tableBody.innerHTML += `
                <tr>
                    <td>${sr++}</td>
                    <td>${row.Enrollment_No}</td>
                    <td>${row.Student_Name}</td>
                    <td>${row.Hostel_Block_No}</td>
                    <td>${row.Hostel_Room_No}</td>
                    <td>${row.Reason}</td>
                    <td>${row.Location}</td>
                    <td>${row.Leaving_Date}</td>
                    <td>${row.Returning_Date}</td>
                    <td>${formatTime(row.Leaving_Time)}</td>
                    <td>${formatTime(row.Returning_Time)}</td>
                    <td style="font-weight:bold; color:${statusColor};">
                        ${row.LeaveStatus}
                    </td>
                </tr>
            `;
        });
    });

}, 5000);

function formatTime(t) {
    let parts = t.split(":");
    let hour = parseInt(parts[0]);
    let min = parts[1];
    let ampm = hour >= 12 ? "PM" : "AM";
    hour = hour % 12 || 12;
    return hour + ":" + min + " " + ampm;
}
</script>

</body>
</html>

<?php $conn->close(); ?>
