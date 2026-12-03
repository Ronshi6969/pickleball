<?php
require_once 'connect.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'player') {
    header("Location: login.php");
    exit;
}

$ref = trim($_GET['ref'] ?? '');
$uid = (int)$_SESSION['user_id'];

$sql = "SELECT b.id, b.reference, b.booking_date, b.start_hour, b.end_hour, b.total_price,
               c.name AS court_name, v.name AS venue_name, v.address, v.city
        FROM bookings b
        JOIN courts c ON c.id = b.court_id
        JOIN venues v ON v.id = c.venue_id
        WHERE b.reference = ? AND b.user_id = ?";
$res = sqlsrv_query($conn, $sql, array($ref, $uid));
$booking = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);

if (!$booking) {
    $_SESSION['flash_error'] = 'Booking not found.';
    header("Location: dashboard.php");
    exit;
}

$pageTitle = 'Booking Confirmed';
include 'header.php';
?>

<div class="container py-4">
  <div class="form-box wide">
    <h1 class="h3 fw-bold text-center mb-2">Booking Confirmed!</h1>
    <p class="text-center text-muted mb-4">Show this reference at the branch: <strong><?php echo htmlspecialchars($booking['reference']); ?></strong></p>

    <table class="table-form mb-4">
      <tr>
        <th>Detail</th>
        <th>Information</th>
      </tr>
      <tr>
        <td>Court</td>
        <td><?php echo htmlspecialchars($booking['court_name']); ?></td>
      </tr>
      <tr>
        <td>Branch</td>
        <td><?php echo htmlspecialchars($booking['venue_name']); ?> (<?php echo htmlspecialchars($booking['city']); ?>)</td>
      </tr>
      <tr>
        <td>Address</td>
        <td><?php echo htmlspecialchars($booking['address']); ?></td>
      </tr>
      <tr>
        <td>Date</td>
        <td><?php echo date_label($booking['booking_date']); ?></td>
      </tr>
      <tr>
        <td>Time</td>
        <td><?php echo hour_label($booking['start_hour']) . ' to ' . (((int)$booking['end_hour'] === 24) ? '12:00 AM' : hour_label($booking['end_hour'])); ?></td>
      </tr>
      <tr>
        <td>Total Amount</td>
        <td class="fw-bold text-success"><?php echo money($booking['total_price']); ?></td>
      </tr>
    </table>

    <p class="small text-muted text-center mb-3">Payment is collected at the branch.</p>

    <div class="d-flex justify-content-center gap-2 flex-wrap">
      <a href="dashboard.php" class="btn btn-green">View My Bookings</a>
      <a href="receipt.php?type=booking&id=<?php echo (int)$booking['id']; ?>" class="btn btn-outline-green">View Receipt</a>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
