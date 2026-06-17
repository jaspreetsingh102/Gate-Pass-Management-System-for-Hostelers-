<?php
// Show all errors for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$conn = new mysqli("localhost", "root", "", "gatepass");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";
$allowed_tables = ['s_db', 'r_db', 'p_db'];

// Handle CSV Upload
if (isset($_POST['upload_csv'])) {
    $table = $_POST['table'];
    $imported = 0;
    $errors = 0;

    if (in_array($table, $allowed_tables)) {
        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === 0) {
            $file = fopen($_FILES['csv_file']['tmp_name'], "r");
            $header = fgetcsv($file); // skip header row

            while (($data = fgetcsv($file, 1000, ",")) !== FALSE) {
                $sql = "";

                // ✅ Student Table (s_db)
                if ($table == "s_db" && count($data) >= 19) {
                    // Enrollment_No handle bigint/null properly
                    if (!empty($data[3])) {
                        $enrollment_no = (int)$data[3]; // bigint value
                    } else {
                        // अगर enrollment empty है तो skip कर दो
                        continue;
                    }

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
                // ✅ Rector Table (r_db)
                elseif ($table == "r_db" && count($data) >= 5) {
                    $sql = "INSERT INTO r_db (Rector_Id, Name, Email, dob, contact)
                            VALUES (
                                '{$conn->real_escape_string($data[0])}',
                                '{$conn->real_escape_string($data[1])}',
                                '{$conn->real_escape_string($data[2])}',
                                '{$conn->real_escape_string($data[3])}',
                                '{$conn->real_escape_string($data[4])}'
                            )";
                } 
                // ✅ Parent Table (p_db)
                elseif ($table == "p_db" && count($data) >= 5) {
                    $sql = "INSERT INTO p_db (Parent_Id, Name, Pr_Email, Password, Contact)
                            VALUES (
                                '{$conn->real_escape_string($data[0])}',
                                '{$conn->real_escape_string($data[1])}',
                                '{$conn->real_escape_string($data[2])}',
                                '{$conn->real_escape_string($data[3])}',
                                '{$conn->real_escape_string($data[4])}'
                            )";
                } else {
                    $errors++;
                }

                if (!empty($sql)) {
                    if ($conn->query($sql)) {
                        $imported++;
                    } else {
                        $errors++;
                        echo "<div class='alert alert-danger'>SQL Error: " . $conn->error . "</div>";
                    }
                }
            }

            fclose($file);
            $message = "<div class='alert alert-success'>$imported rows imported into <b>$table</b>. $errors errors.</div>";
        } else {
            $message = "<div class='alert alert-danger'>CSV Upload Failed.</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Invalid table selected.</div>";
    }
}

// Handle Delete
if (isset($_GET['delete']) && isset($_GET['table'])) {
    $delete_id = $_GET['delete'];
    $table = $_GET['table'];

    $id_column = ($table == 'r_db') ? 'Rector_Id' : (($table == 'p_db') ? 'Parent_Id' : 'Enrollment_No');

    $delete_query = "DELETE FROM $table WHERE $id_column = '{$conn->real_escape_string($delete_id)}'";
    if ($conn->query($delete_query) === TRUE) {
        $message = "<div class='alert alert-success'>Record deleted successfully from $table.</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error deleting record: " . $conn->error . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        h3 { font-weight: 600; margin-bottom: 30px; color: #333; }
        .alert { margin-bottom: 20px; }
        form label { font-weight: 500; }
        .table-responsive { margin-top: 15px; }
        .table th, .table td { vertical-align: middle !important; }
        .btn-sm { margin-right: 5px; }
        .nav-pills .nav-link.active { background-color: #0d6efd; }
        .nav-pills .nav-link { border-radius: 5px; }
        .tab-pane { padding-top: 15px; }
        .table-striped > tbody > tr:nth-child(odd) { background-color: #f2f2f2; }
        a.btn-warning, a.btn-danger { color: white !important; }
        .custom-file-input { cursor: pointer; }
        .custom-file-label { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
    </style>
</head>
<body class="p-4">

<h3>Manage Users</h3>

<?php echo $message; ?>

<!-- CSV Upload Form -->
<form method="POST" enctype="multipart/form-data" class="row g-3 mb-4">
    <div class="col-md-3">
        <label>Select Table</label>
        <select name="table" class="form-select" required>
            <option value="s_db">s_db (Students)</option>
            <option value="r_db">r_db (Rectors)</option>
            <option value="p_db">p_db (Parents)</option>
        </select>
    </div>
    <div class="col-md-4">
        <label>Upload CSV</label>
        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
    </div>
    <div class="col-md-3 align-self-end">
        <button type="submit" name="upload_csv" class="btn btn-primary">Upload</button>
    </div>
</form>

<!-- Navigation Tabs -->
<ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link active" data-bs-toggle="pill" href="#sdb">s_db</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="pill" href="#rdb">r_db</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="pill" href="#pdb">p_db</a></li>
</ul>

<!-- Table Data -->
<div class="tab-content">
    <?php
    foreach ($allowed_tables as $index => $tbl) {
        $active = $index === 0 ? 'active' : '';
        echo "<div class='tab-pane fade show $active' id='" . str_replace('_', '', $tbl) . "'>";
        echo "<h5>Table: $tbl</h5>";
        
        $result = $conn->query("SELECT * FROM $tbl LIMIT 100");
        if ($result && $result->num_rows > 0) {
            echo "<div class='table-responsive'><table class='table table-bordered table-striped'>";
            echo "<thead><tr>";
            while ($fieldinfo = $result->fetch_field()) {
                echo "<th>{$fieldinfo->name}</th>";
            }
            echo "<th>Actions</th></tr></thead><tbody>";

            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                foreach ($row as $value) {
                    echo "<td>$value</td>";
                }

                $id_col = ($tbl == 'r_db') ? 'Rector_Id' : (($tbl == 'p_db') ? 'Parent_Id' : 'Enrollment_No');
                $id_val = $row[$id_col];

                echo "<td>
                        <a href='edit_user.php?table=$tbl&id=$id_val' class='btn btn-sm btn-warning'>Edit</a>
                        <a href='?delete=$id_val&table=$tbl' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?');\">Delete</a>
                      </td>";
                echo "</tr>";
            }

            echo "</tbody></table></div>";
        } else {
            echo "<div class='alert alert-warning'>No data available in $tbl.</div>";
        }

        echo "</div>";
    }
    ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>