<?php
require_once 'security.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

require_once 'db.php';

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Invalid request. Please refresh and try again.';
    } else {
        if (isset($_POST['add_station'])) {
            $name = trim((string)($_POST['station_name'] ?? ''));
            $city = trim((string)($_POST['city'] ?? ''));
            $state = trim((string)($_POST['state'] ?? ''));
            if ($name === '') {
                $error_msg = 'Station name required.';
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO STATION (StationName, City, State) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sss", $name, $city, $state);
                if (mysqli_stmt_execute($stmt)) {
                    $success_msg = 'Station added.';
                } else {
                    error_log("Add station failed: " . mysqli_stmt_error($stmt));
                    $error_msg = 'Error adding station. Please check for duplicate names.';
                }
                mysqli_stmt_close($stmt);
            }
        }
        if (isset($_POST['edit_station'])) {
            $id = (int)($_POST['station_id'] ?? 0);
            $name = trim((string)($_POST['station_name'] ?? ''));
            $city = trim((string)($_POST['city'] ?? ''));
            $state = trim((string)($_POST['state'] ?? ''));
            if ($id > 0 && $name !== '') {
                $stmt = mysqli_prepare($conn, "UPDATE STATION SET StationName = ?, City = ?, State = ? WHERE StationID = ?");
                mysqli_stmt_bind_param($stmt, "sssi", $name, $city, $state, $id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_msg = 'Station updated.';
                } else {
                    error_log("Edit station failed: " . mysqli_stmt_error($stmt));
                    $error_msg = 'Error updating station.';
                }
                mysqli_stmt_close($stmt);
            }
        }
        if (isset($_POST['delete_station'])) {
            $id = (int)($_POST['station_id'] ?? 0);
            if ($id > 0) {
                $stmt = mysqli_prepare($conn, "DELETE FROM STATION WHERE StationID = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_msg = 'Station deleted.';
                } else {
                    error_log("Delete station failed: " . mysqli_stmt_error($stmt));
                    $error_msg = 'Error deleting station. It may be used by a train.';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

$stations = mysqli_query($conn, "SELECT * FROM STATION ORDER BY StationName");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Admin - Stations</title>
    <link rel="stylesheet" href="style.css">
    <style>.container{padding:20px;} .form-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;}</style>
</head>
<body>
    <div class="container">
        <div class="section">
            <h2>Manage Stations</h2>
            <?php if ($success_msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
            <?php if ($error_msg): ?><div class="alert alert-error"><?php echo htmlspecialchars($error_msg); ?></div><?php endif; ?>

            <h3>Add Station</h3>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <div class="form-group"><label>Name</label><input name="station_name" required></div>
                    <div class="form-group"><label>City</label><input name="city"></div>
                    <div class="form-group"><label>State</label><input name="state"></div>
                </div>
                <div style="margin-top:8px;"><button class="btn btn-primary" name="add_station" type="submit">Add</button></div>
            </form>

            <h3 style="margin-top:16px;">Stations</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>ID</th><th>Name</th><th>City</th><th>State</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php if ($stations && mysqli_num_rows($stations)>0) { while ($s = mysqli_fetch_assoc($stations)) { echo '<tr>'; echo '<td>'.(int)$s['StationID'].'</td>'; echo '<td>'.htmlspecialchars($s['StationName']).'</td>'; echo '<td>'.htmlspecialchars($s['City']).'</td>'; echo '<td>'.htmlspecialchars($s['State']).'</td>'; echo '<td><div class="action-buttons">'; echo '<button class="btn btn-small btn-primary" onclick="openEdit('.(int)$s['StationID'].','.js_arg($s['StationName']).','.js_arg($s['City']).','.js_arg($s['State']).')">Edit</button>'; echo '<form method="POST" style="display:inline;margin-left:8px;">'.csrf_field().'<input type="hidden" name="station_id" value="'.(int)$s['StationID'].'"><button class="btn btn-small btn-danger" name="delete_station" onclick="return confirm(\'Delete station?\')">Delete</button></form>'; echo '</div></td>'; echo '</tr>'; } } else { echo '<tr><td colspan="5">No stations</td></tr>'; } ?>
                    </tbody>
                </table>
            </div>

            <p style="margin-top:12px;"><a href="admin_dashboard.php">Back to Admin Dashboard</a></p>
        </div>
    </div>

    <div id="editModal" class="modal" style="display:none;">
        <div class="modal-content">
            <h2>Edit Station</h2>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" id="edit_sid" name="station_id">
                <div class="form-grid">
                    <div class="form-group"><label>Name</label><input id="edit_sname" name="station_name"></div>
                    <div class="form-group"><label>City</label><input id="edit_scity" name="city"></div>
                    <div class="form-group"><label>State</label><input id="edit_sstate" name="state"></div>
                </div>
                <div style="margin-top:8px;"><button class="btn btn-primary" name="edit_station" type="submit">Save</button> <button type="button" class="btn" onclick="closeEdit()">Cancel</button></div>
            </form>
        </div>
    </div>

    <script>
    function openEdit(id,name,city,state){document.getElementById('edit_sid').value=id;document.getElementById('edit_sname').value=name;document.getElementById('edit_scity').value=city;document.getElementById('edit_sstate').value=state;document.getElementById('editModal').style.display='flex';}
    function closeEdit(){document.getElementById('editModal').style.display='none';}
    </script>
</body>
</html>
