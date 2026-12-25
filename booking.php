<?php
require_once 'security.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: index.php');
    exit();
}

require_once 'db.php';

$user_id = (int)$_SESSION['user_id'];
$train_id = isset($_GET['train_id']) ? (int)$_GET['train_id'] : 0;
$success_msg = '';
$error_msg = '';

// Get train info
$train = null;
if ($train_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM TRAIN WHERE TrainID = ?");
    mysqli_stmt_bind_param($stmt, "i", $train_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
        $train = mysqli_fetch_assoc($res);
    }
    mysqli_stmt_close($stmt);
}

// Handle booking POST (multiple passengers)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_ticket'])) {
    if (!verify_csrf()) {
        $error_msg = 'Invalid request. Please refresh and try again.';
    } else {
        $train_id = (int)($_POST['train_id'] ?? 0);
        $selected = $_POST['passenger_id'] ?? array();
        $passenger_ids = is_array($selected) ? $selected : array($selected);

        $tstmt = mysqli_prepare($conn, "SELECT * FROM TRAIN WHERE TrainID = ?");
        mysqli_stmt_bind_param($tstmt, "i", $train_id);
        mysqli_stmt_execute($tstmt);
        $train_q = mysqli_stmt_get_result($tstmt);
        $train = $train_q ? mysqli_fetch_assoc($train_q) : null;
        mysqli_stmt_close($tstmt);

        if (!$train) {
            $error_msg = 'Train not found.';
        } else {
            $bstmt = mysqli_prepare($conn, "SELECT COUNT(*) as booked FROM TICKET WHERE TrainID = ? AND Status = 'CNF'");
            mysqli_stmt_bind_param($bstmt, "i", $train_id);
            mysqli_stmt_execute($bstmt);
            $booked_q = mysqli_stmt_get_result($bstmt);
            $booked = $booked_q ? mysqli_fetch_assoc($booked_q) : array('booked' => 0);
            mysqli_stmt_close($bstmt);
            $booked_count = (int)$booked['booked'];

            $booking_date = date('Y-m-d');
            $own_stmt = mysqli_prepare($conn, "SELECT PassengerID FROM PASSENGER WHERE PassengerID = ? AND UserID = ? LIMIT 1");
            $ins_stmt = mysqli_prepare($conn, "INSERT INTO TICKET (UserID, TrainID, PassengerID, Status, BookingDate, Fare) VALUES (?, ?, ?, ?, ?, ?)");

            $results = array();
            foreach ($passenger_ids as $pid) {
                $pid = (int)$pid;
                mysqli_stmt_bind_param($own_stmt, "ii", $pid, $user_id);
                mysqli_stmt_execute($own_stmt);
                $own_res = mysqli_stmt_get_result($own_stmt);
                if (!$own_res || mysqli_num_rows($own_res) === 0) {
                    $results[] = array('pid' => $pid, 'status' => 'ERROR', 'error' => 'Invalid passenger');
                    continue;
                }

                if ($booked_count < (int)$train['TotalSeats']) {
                    $status = 'CNF';
                    $fare = (float)$train['Fare'];
                    $booked_count++;
                } else {
                    $status = 'WTL';
                    $fare = 0.0;
                }

                mysqli_stmt_bind_param($ins_stmt, "iiissd", $user_id, $train_id, $pid, $status, $booking_date, $fare);
                if (mysqli_stmt_execute($ins_stmt)) {
                    $results[] = array('pid' => $pid, 'status' => $status);
                } else {
                    error_log("Booking insert failed: " . mysqli_stmt_error($ins_stmt));
                    $results[] = array('pid' => $pid, 'status' => 'ERROR', 'error' => 'Could not create ticket');
                }
            }
            mysqli_stmt_close($own_stmt);
            mysqli_stmt_close($ins_stmt);

            $success = array();
            $errors = array();
            foreach ($results as $r) {
                if ($r['status'] === 'ERROR') {
                    $errors[] = 'PID ' . $r['pid'] . ': ' . $r['error'];
                } else {
                    $success[] = 'PID ' . $r['pid'] . ' (' . $r['status'] . ')';
                }
            }
            if (count($success)) $success_msg = 'Tickets: ' . implode(', ', $success);
            if (count($errors)) $error_msg = 'Errors: ' . implode('; ', $errors);
        }
    }
}

// Get user's passengers
$pstmt = mysqli_prepare($conn, "SELECT * FROM PASSENGER WHERE UserID = ?");
mysqli_stmt_bind_param($pstmt, "i", $user_id);
mysqli_stmt_execute($pstmt);
$passengers_result = mysqli_stmt_get_result($pstmt);
mysqli_stmt_close($pstmt);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Book Ticket</title>
    <link rel="stylesheet" href="style.css">
    <style>.container{padding:20px;} select[multiple]{min-height:120px;}</style>
</head>
<body>
    <div class="container">
        <h2>Book Ticket</h2>
        <?php if ($train): ?>
            <p><strong><?php echo htmlspecialchars($train['TrainNumber'].' - '.$train['TrainName']); ?></strong></p>
            <p style="margin:6px 0 12px 0; color:#444; font-size:14px;">Departure: <?php echo !empty($train['DepartureTime'])?htmlspecialchars(substr($train['DepartureTime'],0,5)):'-'; ?> &nbsp; | &nbsp; Arrival: <?php echo !empty($train['ArrivalTime'])?htmlspecialchars(substr($train['ArrivalTime'],0,5)):'-'; ?></p>
            <?php if ($success_msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
            <?php if ($error_msg): ?><div class="alert alert-error"><?php echo htmlspecialchars($error_msg); ?></div><?php endif; ?>

            <form method="POST" action="booking.php?train_id=<?php echo $train_id; ?>">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="train_id" value="<?php echo $train_id; ?>">
                <div class="form-section">
                    <div class="form-group">
                        <label for="passenger_id">Select Passenger(s)</label>
                        <select id="passenger_id" name="passenger_id[]" multiple required>
                            <?php while ($p = mysqli_fetch_assoc($passengers_result)) { echo '<option value="'.$p['PassengerID'].'">'.htmlspecialchars($p['PassengerName']).'</option>'; } ?>
                        </select>
                        <p style="font-size:12px; color:#666; margin-top:8px;">Hold Ctrl (Windows) / Cmd (Mac) to select multiple.</p>
                    </div>
                </div>
                <div style="margin-top:12px;">
                    <button class="btn btn-primary" type="submit" name="book_ticket">Confirm Booking</button>
                    <a href="search.php" class="btn" style="background:#eee; margin-left:8px;">Back</a>
                </div>
            </form>
        <?php else: ?>
            <p>Train not found. <a href="search.php">Search trains</a>.</p>
        <?php endif; ?>
    </div>
</body>
</html>
