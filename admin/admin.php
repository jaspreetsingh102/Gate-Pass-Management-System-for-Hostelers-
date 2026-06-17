    <?php
    // Database connection
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "gatepass";

    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

    $tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';

    // Dashboard Counts
    $sql_users = "SELECT COUNT(*) AS total_users FROM s_db";
    $result_users = $conn->query($sql_users);
    $usersCount = ($result_users && $result_users->num_rows > 0) ? $result_users->fetch_assoc()['total_users'] : 0;

    $sql_requests = "SELECT COUNT(*) AS total_requests FROM leave_requests";
    $result_requests = $conn->query($sql_requests);
    $requestsCount = ($result_requests && $result_requests->num_rows > 0) ? $result_requests->fetch_assoc()['total_requests'] : 0;

    $sql_approved = "SELECT COUNT(*) AS approved FROM leave_requests WHERE status='approved'";
    $result_approved = $conn->query($sql_approved);
    $approvedCount = ($result_approved && $result_approved->num_rows > 0) ? $result_approved->fetch_assoc()['approved'] : 0;

    $sql_rejected = "SELECT COUNT(*) AS rejected FROM leave_requests WHERE status='rejected'";
    $result_rejected = $conn->query($sql_rejected);
    $rejectedCount = ($result_rejected && $result_rejected->num_rows > 0) ? $result_rejected->fetch_assoc()['rejected'] : 0;

    $message = "";
    $allowed_tables = ['s_db', 'r_db', 'p_db'];

    /* ---------- CSV Upload + Delete + Edit ---------- */
    if ($tab == 'manage') {
        // CSV Upload
        if (isset($_POST['upload_csv'])) {
            $table = $_POST['table'];
            $imported = 0; $errors = 0;
            if (in_array($table, $allowed_tables)) {
                if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === 0) {
                    $file = fopen($_FILES['csv_file']['tmp_name'], "r");
                    $header = fgetcsv($file);
                    while (($data = fgetcsv($file, 1000, ",")) !== FALSE) {
                        $sql = "";
                        if ($table == "s_db" && count($data) >= 19) {
                            $enrollment_no = (int)$data[3];
                            $sql = "INSERT INTO s_db 
                            (SurName, Student_Name, Father_Name, Enrollment_No, Email_id, S_contact_No, Password, Institute, Batch, Department, Hostel_Block_No, Hostel_Room_No, Address_Line1, Address_Line2, s_DOB, P_Full_Name, P_contact_No_1, P_contact_No_2, P_email_id)
                            VALUES (
                                '{$conn->real_escape_string($data[0])}',
                                '{$conn->real_escape_string($data[1])}',
                                '{$conn->real_escape_string($data[2])}',
                                $enrollment_no,
                                '{$conn->real_escape_string($data[4])}',
                                '{$conn->real_escape_string($data[5])}',
                                '{$conn->real_escape_string($data[6])}',
                                '{$conn->real_escape_string($data[7])}',
                                '{$conn->real_escape_string($data[8])}',
                                '{$conn->real_escape_string($data[9])}',
                                '{$conn->real_escape_string($data[10])}',
                                '{$conn->real_escape_string($data[11])}',
                                '{$conn->real_escape_string($data[12])}',
                                '{$conn->real_escape_string($data[13])}',
                                '{$conn->real_escape_string($data[14])}',
                                '{$conn->real_escape_string($data[15])}',
                                '{$conn->real_escape_string($data[16])}',
                                '{$conn->real_escape_string($data[17])}',
                                '{$conn->real_escape_string($data[18])}'
                            )
                            ON DUPLICATE KEY UPDATE 
                                SurName = VALUES(SurName),
                                Student_Name = VALUES(Student_Name),
                                Father_Name = VALUES(Father_Name),
                                Email_id = VALUES(Email_id),
                                S_contact_No = VALUES(S_contact_No),
                                Password = VALUES(Password),
                                Institute = VALUES(Institute),
                                Batch = VALUES(Batch),
                                Department = VALUES(Department),
                                Hostel_Block_No = VALUES(Hostel_Block_No),
                                Hostel_Room_No = VALUES(Hostel_Room_No),
                                Address_Line1 = VALUES(Address_Line1),
                                Address_Line2 = VALUES(Address_Line2),
                                s_DOB = VALUES(s_DOB),
                                P_Full_Name = VALUES(P_Full_Name),
                                P_contact_No_1 = VALUES(P_contact_No_1),
                                P_contact_No_2 = VALUES(P_contact_No_2),
                                P_email_id = VALUES(P_email_id)";
                        }
                        else { $errors++; }
                        if (!empty($sql)) {
                            if ($conn->query($sql)) { $imported++; } else { $errors++; }
                        }
                    }
                    fclose($file);
                    $message = "<div class='alert alert-success'>$imported rows imported into <b>$table</b>. $errors errors.</div>";
                }
            }
        }
// Delete
if (isset($_GET['delete']) && isset($_GET['table'])) {
    $delete_id = $conn->real_escape_string($_GET['delete']);
    $table = $_GET['table'];

    // Detect correct ID column
    if ($table == "s_db") {
        $id_column = "Enrollment_No";
    } 
    else if ($table == "r_db") {
        $id_column = "R_Email";
    } 
    else {
        $id_column = "id"; // fallback
    }

    // If deleting from s_db → remove child leave_requests first
    if ($table == "s_db") {
        $conn->query("DELETE FROM leave_requests WHERE Enrollment_No = '$delete_id'");
    }

    // Delete from main table
    $delete_query = "DELETE FROM $table WHERE $id_column = '$delete_id'";

    if ($conn->query($delete_query) === TRUE) {
        $message = "<div class='alert alert-success'>Record deleted successfully from $table.</div>";
    } else {
        $message = "<div class='alert alert-danger'>
                        Error deleting record: " . $conn->error . "
                    </div>";
    }
}

        // Edit Save
        if (isset($_POST['save_edit'])) {
            $table = $_POST['table'];
            $id_col = $_POST['id_col'];
            $id_val = $_POST['id_val'];
            $updates = [];
            foreach ($_POST as $key=>$val) {
                if ($key!='save_edit' && $key!='table' && $key!='id_col' && $key!='id_val') {
                    $updates[] = "$key='".$conn->real_escape_string($val)."'";
                }
            }
            $sql = "UPDATE $table SET ".implode(",",$updates)." WHERE $id_col='$id_val'";
            if ($conn->query($sql)) {
                $message = "<div class='alert alert-success'>Record updated successfully in $table.</div>";
            } else {
                $message = "<div class='alert alert-danger'>Error: ".$conn->error."</div>";
            }
        }
    }
    date_default_timezone_set("Asia/Kolkata");

    ?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <title>Admin Dashboard</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
        body {
            font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
            background: linear-gradient(135deg, #e0e7ff 0%, #f8fafc 100%);
            margin: 0;
        }

        .sidebar {
            height: 100vh;
            width: 220px;
            position: fixed;
            top: 0;
            left: 0;
            background: linear-gradient(135deg, #0d6efd 60%, #07c8f9 100%);
            color: #fff;
            padding: 22px 15px 5px 15px;
            z-index: 999;
            box-shadow: 2px 0 16px rgba(13, 110, 253, 0.08);
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .sidebar .avatar {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            box-shadow: 0 2px 8px rgba(13, 110, 253, 0.15);
            margin-bottom: 10px;
            background: #fff;
        }

        .sidebar h2 {
            font-size: 19px;
            font-weight: 800;
            text-align: center;
            margin-bottom: 12px;
        }

        .sidebar .btn {
            margin-bottom: 7px;
            font-size: 17px;
            font-weight: 500;
            border-radius: 8px;
            transition: box-shadow .2s
        }

        .sidebar .btn.active,
        .sidebar .btn:hover {
            box-shadow: 0 2px 12px rgba(34, 193, 195, 0.14);
        }

        .topbar {
            background-color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 12px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            font-family: 'Segoe UI', sans-serif;
            text-align: center;
        }

        .topbar .greet {
            font-size: 18px;
            font-weight: 600;
            color: #333333;
            margin-bottom: 4px;
        }

        .topbar small {
            font-size: 14px;
            color: #666666;
        }

        .content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }

        .topbar {
            background-color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            font-family: 'Segoe UI', sans-serif;
        }

        .topbar .greet {
            font-size: 18px;
            font-weight: 600;
            color: #333333;
        }

        .topbar small {
            font-size: 14px;
            color: #666666;
        }


        .cards-row {
            margin-bottom: 30px;
        }

        .metric-card {
            background: linear-gradient(120deg, #fff 60%, #07c8f915 100%);
            color: #222;
            text-align: center;
            border-radius: 17px;
            box-shadow: 0 2px 14px 0 rgba(13, 110, 253, .07);
            margin-right: 19px;
            margin-bottom: 19px;
            padding: 35px 18px 29px 18px;
            position: relative;
            transition: transform .18s, box-shadow .18s;
        }

        .metric-card:hover {
            transform: translateY(-7px) scale(1.04);
            box-shadow: 0 10px 35px 0 rgba(13, 110, 253, .14);
        }

        .metric-card .metric-icon {
            font-size: 36px;
            margin-bottom: 7px;
        }

        .metric-card .metric-label {
            font-size: 18px;
            font-weight: 600;
        }

        .metric-card .metric-value {
            font-size: 32px;
            font-weight: 700;
        }

        .metric-card .metric-value[data-value]:not(:empty)::after {
            content: ' ';
            animation: countUpAnim 1.2s;
        }

        @keyframes countUpAnim {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .table-responsive {
            margin-bottom: 26px;
        }

        .table-striped>tbody>tr:nth-of-type(odd) {
            background-color: #f3f7fe;
        }

        .table th {
            background: #E0E7FF !important;
            font-weight: 600;
        }

        .table td,
        .table th {
            vertical-align: middle;
        }

        .btn-group .btn {
            margin-right: 5px;
        }

        .bg-gradient {
            background: linear-gradient(90deg, #2b6cff 80%, #34e5d9 100%) !important;
        }

        .alert {
            margin: 10px 0;
        }

        .modal-header {
            background: linear-gradient(95deg, #2b6cff 80%, #34e5d9 100%);
            color: #fff;
        }

        .collapse-row {
            background: #f5feff;
        }

        input[type="file"]::-webkit-file-upload-button {
            color: #fff;
            background: #0d6efd;
            border: none;
            padding: 6px 16px;
            border-radius: 6px
        }

        .form-label,
        .form-select,
        .form-control {
            font-size: 15px;
        }
        </style>
    </head>

    <body>
        <!-- Sidebar -->
        <div class="sidebar">
            <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" class="avatar" alt="Admin Avatar">
            <h2>Admin Panel</h2>
            <button class="btn btn-<?php echo ($tab=='dashboard')?'light active':'outline-light'; ?>"
                onclick="window.location.href='?tab=dashboard'"><i class="bi bi-bar-chart-fill"></i> Dashboard</button>
            <button class="btn btn-<?php echo ($tab=='manage')?'light active':'outline-light'; ?>"
                onclick="window.location.href='?tab=manage'"><i class="bi bi-people-fill"></i> Manage Users</button>
        </div>
        <!-- Content -->
        <div class="content">
            <div class="topbar shadow-sm mb-4">
                <span class="greet">👋 Welcome, Admin</span>
                <small><?php echo date("l, M d, Y h:i A"); ?></small>
            </div>
            <?php if ($tab == 'dashboard') { ?>
            <!-- Dashboard Cards -->
            <div class="row g-4">
                <div class="col-md-3">
                    <div class="card text-center shadow border-0 bg-primary text-white">
                        <div class="card-body">
                            <h5>👤 Students</h5>
                            <p class="display-6 fw-bold"><?php echo $usersCount; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center shadow border-0 bg-info text-white">
                        <div class="card-body">
                            <h5>📋 Requests</h5>
                            <p class="display-6 fw-bold"><?php echo $requestsCount; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center shadow border-0 bg-success text-white">
                        <div class="card-body">
                            <h5>✅ Approved</h5>
                            <p class="display-6 fw-bold"><?php echo $approvedCount; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center shadow border-0 bg-danger text-white">
                        <div class="card-body">
                            <h5>❌ Rejected</h5>
                            <p class="display-6 fw-bold"><?php echo $rejectedCount; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php } elseif ($tab == 'manage') { ?>
            <h3 class="mb-3">⚙️ Manage Users (Students)</h3>
            <?php echo $message; ?>
            <!-- Edit Form -->
            <?php if (isset($_GET['edit']) && isset($_GET['table'])) { 
            $table = $_GET['table'];
            $id_val = $_GET['edit'];
            $id_col = 'Enrollment_No';
            $res = $conn->query("SELECT * FROM $table WHERE $id_col='$id_val'");
            if ($res && $row=$res->fetch_assoc()) { ?>
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5>Edit Student Record</h5>
                    <form method="POST">
                        <input type="hidden" name="table" value="<?php echo $table; ?>">
                        <input type="hidden" name="id_col" value="<?php echo $id_col; ?>">
                        <input type="hidden" name="id_val" value="<?php echo $id_val; ?>">
                        <div class="row">
                            <?php foreach ($row as $col=>$val) { ?>
                            <div class="col-md-4 mb-2">
                                <label class="form-label fw-bold"><?php echo $col; ?></label>
                                <input type="text" class="form-control" name="<?php echo $col; ?>"
                                    value="<?php echo htmlspecialchars($val); ?>"
                                    <?php echo ($col==$id_col)?'readonly':''; ?>>
                            </div>
                            <?php } ?>
                        </div>
                        <button type="submit" name="save_edit" class="btn btn-success mt-2">💾 Save Changes</button>
                        <a href="admin.php?tab=manage" class="btn btn-secondary mt-2">❌ Close</a>
                    </form>
                </div>
            </div>
            <?php } } ?>
            <!-- CSV Upload Form -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="fw-semibold mb-2"><i class="bi bi-file-earmark-arrow-up"></i> Upload CSV</h5>
                    <form method="POST" enctype="multipart/form-data" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Select Table</label>
                            <select name="table" class="form-select" required>
                                <option value="s_db">s_db (Students)</option>
                                <option value="r_db">r_db (Rectors)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Choose CSV File</label>
                            <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        </div>
                        <div class="col-md-3 align-self-end d-flex gap-2">
                            <button type="submit" name="upload_csv" class="btn btn-primary"><i class="bi bi-upload"></i>
                                Upload</button>
                            <a href="Student_Data_Format.csv" class="btn btn-secondary"><i class="bi bi-download"></i>
                                Download Format</a>
                        </div>
                    </form>
                </div>
            </div>
            <ul class="nav nav-pills mb-3">
                <li class="nav-item"><a class="nav-link active" data-bs-toggle="pill" href="#sdb">s_db</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="pill" href="#rdb">r_db</a></li>
            </ul>
            <!-- Table -->
    <div class="tab-content">

        <!-- ======================= TAB 1 : s_db ======================= -->
        <div class="tab-pane fade active show" id="sdb">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5>Table: s_db</h5>

                <!-- Search Box -->
                <input type="text" class="form-control w-25" placeholder="Search..."
                    onkeyup="searchTable(this, 's_db')">
            </div>

            <?php
            $result = $conn->query("SELECT * FROM s_db ORDER BY Enrollment_No ASC");
            
            if ($result && $result->num_rows > 0) {
                echo "<div class='table-responsive'>
                        <table id='table_s_db' class='table table-bordered table-striped'>
                        <thead><tr>";

                $important_cols = ['Enrollment_No','Student_Name','Email_id'];
                foreach ($important_cols as $col) { echo "<th>$col</th>"; }

                echo "<th>Actions</th></tr></thead><tbody>";

                while ($row = $result->fetch_assoc()) {

                    echo "<tr>";
                    foreach ($important_cols as $col) {
                        echo "<td>".$row[$col]."</td>";
                    }

                    $collapseId = "s_db_".$row[$important_cols[0]];

                    echo "<td>
                            <a href='?tab=manage&edit=".$row[$important_cols[0]]."&table=s_db' 
                            class='btn btn-sm btn-warning'>Edit</a>

                            <a href='?tab=manage&delete=".$row[$important_cols[0]]."&table=s_db' 
                            class='btn btn-sm btn-danger'
                            onclick=\"return confirm('Are you sure?');\">Delete</a>

                            <button class='btn btn-sm btn-info' type='button'
                                data-bs-toggle='collapse'
                                data-bs-target='#$collapseId'>View More</button>
                        </td>";

                    echo "</tr>";

                    echo "<tr class='collapse' id='$collapseId'>
                            <td colspan='".(count($important_cols)+1)."'>
                                <strong>More Details:</strong><br>";

                    foreach ($row as $col => $val) {
                        if (!in_array($col, $important_cols)) {
                            echo "<b>$col:</b> $val<br>";
                        }
                    }

                    echo "</td></tr>";
                }

                echo "</tbody></table></div>";

            } else {
                echo "<div class='alert alert-warning'>No data available in s_db.</div>";
            }
            ?>
        </div>



        <!-- ======================= TAB 2 : r_db ======================= -->
        <div class="tab-pane fade" id="rdb">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h5>Table: r_db</h5>

        <!-- Search Box -->
        <input type="text" class="form-control w-25" placeholder="Search..."
               onkeyup="searchTable(this, 'r_db')">
    </div>

    <?php
    // Important Columns
    $important_r_cols = ['R_Name', 'R_Email', 'Hostel_Block_No'];

    // Fetch Data
    $qr = $conn->query("SELECT * FROM r_db ORDER BY Hostel_Block_No ASC");

    if ($qr && $qr->num_rows > 0) {

        echo "<div class='table-responsive'>
                <table id='table_r_db' class='table table-bordered table-striped'>
                    <thead><tr>";

        // Table Headers
        foreach ($important_r_cols as $col) { echo "<th>$col</th>"; }

        echo "<th>More</th></tr></thead><tbody>";

        // Loop Rows
        while ($row = $qr->fetch_assoc()) {

            echo "<tr>";

            // Show important columns
            foreach ($important_r_cols as $col) {
                echo "<td>".$row[$col]."</td>";
            }

            // Unique collapse ID
            $collapseId = "r_db_".$row['Hostel_Block_No'];

            echo "<td>
                    <button class='btn btn-sm btn-info' type='button'
                        data-bs-toggle='collapse'
                        data-bs-target='#$collapseId'>View More</button>
                  </td>";

            echo "</tr>";

            // Collapse Section
            echo "<tr class='collapse' id='$collapseId'>
                    <td colspan='".(count($important_r_cols)+1)."'>

                        <strong>More Details:</strong><br>";

            foreach ($row as $col => $val) {
                if (!in_array($col, $important_r_cols)) {
                    echo "<b>$col:</b> $val<br>";
                }
            }

            echo "</td></tr>";
        }

        echo "</tbody></table></div>";

    } else {
        echo "<div class='alert alert-warning'>No data available in r_db.</div>";
    }
    ?>
</div>



    </div>

            <?php } ?>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
        function searchTable(input, tableName) {
            let filter = input.value.toLowerCase();
            let rows = document.querySelectorAll("#table_" + tableName + " tbody tr");
            rows.forEach(row => {
                if (!row.classList.contains("collapse")) {
                    let text = row.innerText.toLowerCase();
                    row.style.display = text.includes(filter) ? "" : "none";
                }
            });
        }
        </script>
    </body>

    </html>