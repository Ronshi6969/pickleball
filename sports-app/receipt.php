<?php
require_once 'connect.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'player') {
    header("Location: login.php");
    exit;
}

$uid = (int)$_SESSION['user_id'];
$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);

if ($type === 'booking') {
    $sql = "SELECT b.reference, b.total_price AS amount, b.status, b.created_at, b.booking_date AS d,
                   b.start_hour, b.end_hour, c.name AS item, v.name AS venue
            FROM bookings b
            JOIN courts c ON c.id = b.court_id
            JOIN venues v ON v.id = c.venue_id
            WHERE b.id = ? AND b.user_id = ?";
} elseif ($type === 'openplay') {
    $sql = "SELECT CONCAT('OP-', r.id) AS reference, r.amount, r.status, r.created_at, o.play_date AS d,
                   o.start_time, o.end_time, r.slots, o.title AS item, v.name AS venue
            FROM open_play_registrations r
            JOIN open_plays o ON o.id = r.open_play_id
            JOIN venues v ON v.id = o.venue_id
            WHERE r.id = ? AND r.user_id = ?";
} else {
    $_SESSION['flash_error'] = 'Receipt not found.';
    header("Location: dashboard.php");
    exit;
}

$res = sqlsrv_query($conn, $sql, array($id, $uid));
$r = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);

if (!$r) {
    $_SESSION['flash_error'] = 'Receipt not found.';
    header("Location: dashboard.php");
    exit;
}

$timeText = ($type === 'booking')
    ? hour_label($r['start_hour']) . ' to ' . (((int)$r['end_hour'] === 24) ? '12:00 AM' : hour_label($r['end_hour']))
    : time_label($r['start_time']) . ' to ' . time_label($r['end_time']);
$issuedText = date('M j, Y g:i A', strtotime($r['created_at']));
$statusText = ($type === 'openplay' && $r['status'] === 'cancelled') ? 'Left' : ucfirst($r['status']);

$pageTitle = 'Receipt';
include 'header.php';
?>

<div class="container py-4">
  <div class="receipt-box">
    <h1 class="h4 fw-bold text-success mb-1">Play Together Pickleball</h1>
    <p class="small text-muted mb-3">
      Receipt: <strong><?php echo htmlspecialchars($r['reference']); ?></strong><br>
      Issued: <?php echo htmlspecialchars($issuedText); ?>
    </p>

    <table class="table-form mb-3">
      <tr>
        <td>Player</td>
        <td><?php echo htmlspecialchars($_SESSION['name']); ?></td>
      </tr>
      <tr>
        <td><?php echo $type === 'booking' ? 'Court' : 'Open Play'; ?></td>
        <td><?php echo htmlspecialchars($r['item']); ?></td>
      </tr>
      <tr>
        <td>Branch</td>
        <td><?php echo htmlspecialchars($r['venue']); ?></td>
      </tr>
      <tr>
        <td>Date</td>
        <td><?php echo date_label($r['d']); ?></td>
      </tr>
      <tr>
        <td>Time</td>
        <td><?php echo htmlspecialchars($timeText); ?></td>
      </tr>
      <?php if ($type === 'openplay'): ?>
        <tr>
          <td>Slots</td>
          <td><?php echo (int)$r['slots']; ?></td>
        </tr>
      <?php endif; ?>
      <tr>
        <td>Status</td>
        <td><?php echo htmlspecialchars($statusText); ?></td>
      </tr>
      <tr class="section">
        <td>Total Amount</td>
        <td><?php echo money($r['amount']); ?></td>
      </tr>
    </table>

    <p class="small text-muted mb-3">Payment is collected at the branch.</p>

    <a href="dashboard.php?tab=history" class="btn btn-outline-green w-100">Back to My Plays</a>
  </div>
</div>

<?php include 'footer.php'; ?>
