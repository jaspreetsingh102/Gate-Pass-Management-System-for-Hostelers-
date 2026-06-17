<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "gatepass";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

$table = $_GET['table'] ?? '';
$id = $_GET['id'] ?? '';

$allowed_tables = ['s_db', 'r_db', 'p_db'];
if (!in_array($table, $allowed_tables) || empty($id)) {
    echo "<div class='alert alert-danger'>Invalid request.</div>";
    exit;
}

$id_column = ($table == 'r_db') ? 'Rector_Id' : (($table == 'p_db') ? 'Parent_Id' : 'Enrollment_No');

// --- If update form is submitted ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = $_POST;
    $set_values = [];

    foreach ($fields as $key => $value) {
        if ($key !== 'id' && $key !== 'table') {
            $set_values[] = "$key = '{$conn->real_escape_string($value)}'";
        }
    }
    $sql_update = "UPDATE $table SET " . implode(',', $set_values) . " WHERE $id_column = '{$conn->real_escape_string($_POST['id'])}'";

    if ($conn->query($sql_update)) {
        echo "<div class='alert alert-success'>Record updated successfully!</div>";
    } else {
        echo "<div class='alert alert-danger'>Failed to update record: " . $conn->error . "</div>";
    }
    exit;
}

// --- Fetch record to edit ---
$sql = "SELECT * FROM $table WHERE $id_column = '{$conn->real_escape_string($id)}'";
$result = $conn->query($sql);
if (!$result || $result->num_rows === 0) {
    echo "<div class='alert alert-warning'>Record not found.</div>";
    exit;
}
$row = $result->fetch_assoc();
?>

<form method="POST" id="editForm" onsubmit="submitEditForm(event)">
    <input type="hidden" name="table" value="<?php echo htmlspecialchars($table); ?>">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
    <div class="row g-3">
        <?php foreach ($row as $column => $value) { ?>
        <div class="col-md-6">
            <label class="form-label"><b><?php echo htmlspecialchars($column); ?></b></label>
            <input type="text" name="<?php echo htmlspecialchars($column); ?>" class="form-control"
                value="<?php echo htmlspecialchars($value); ?>"
                <?php echo ($column == $id_column) ? 'readonly' : ''; ?>>
        </div>
        <?php } ?>
    </div>
    <div class="mt-4 text-end">
        <button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Save Changes</button>
    </div>
</form>

<script>
function submitEditForm(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    fetch('edit_user.php?table=' + formData.get('table') + '&id=' + formData.get('id'), {
            method: 'POST',
            body: formData
        })
        .then(res => res.text())
        .then(response => {
            document.getElementById('editModalBody').innerHTML = response;
        })
        .catch(() => {
            document.getElementById('editModalBody').innerHTML =
                "<div class='alert alert-danger'>Error updating data.</div>";
        });
}
</script>