<?php
require_once 'connect.php';

$pid = pickleball_id($conn);
$location = trim($_GET['location'] ?? '');

// Available branch locations + court count
$sqlLocs = "SELECT v.city, v.name, COUNT(c.id) AS court_count
            FROM venues v
            LEFT JOIN courts c ON c.venue_id = v.id AND c.is_active = 1 AND c.sport_id = ?
            GROUP BY v.city, v.name
            ORDER BY v.city";
$resLocs = sqlsrv_query($conn, $sqlLocs, array($pid));
$locations = [];
while ($row = sqlsrv_fetch_array($resLocs, SQLSRV_FETCH_ASSOC)) {
    $locations[] = $row;
}

// Matching active pickleball courts
$sqlCourts = "SELECT c.id, c.name, c.hourly_rate, v.name AS venue_name, v.address, v.city, v.photo, v.opening_hour, v.closing_hour
              FROM courts c
              JOIN venues v ON v.id = c.venue_id
              WHERE c.is_active = 1 AND c.sport_id = ?";
$params = array($pid);
if ($location !== '') {
    $sqlCourts .= " AND (v.city LIKE ? OR v.address LIKE ?)";
    $like = '%' . $location . '%';
    $params[] = $like;
    $params[] = $like;
}
$sqlCourts .= " ORDER BY v.city, c.name";
$resCourts = sqlsrv_query($conn, $sqlCourts, $params);
$courts = [];
while ($row = sqlsrv_fetch_array($resCourts, SQLSRV_FETCH_ASSOC)) {
    $courts[] = $row;
}

$pageTitle = 'Pickleball Courts';
$activeNav = 'courts';
include 'header.php';
?>

<div class="container py-5">
  <h1 class="fw-bold mb-1">Pickleball Courts</h1>
  <p class="text-muted mb-4">Choose a branch location in Cavite to view available courts.</p>

  <!-- Location-only search form with HTML5 datalist + clickable branch links -->
  <div class="card mb-4">
    <div class="card-body">
      <form method="GET" action="venues.php" class="row g-2 align-items-end">
        <div class="col-12 col-md-8">
          <label for="location" class="form-label fw-semibold">Location</label>
          <input type="text" class="form-control" id="location" name="location" list="branch-locations" value="<?php echo htmlspecialchars($location); ?>" placeholder="Select or type branch location (Silang, Dasmarinas, Imus, Bacoor, Trece)">
          <datalist id="branch-locations">
            <?php foreach ($locations as $l): ?>
              <option value="<?php echo htmlspecialchars($l['city']); ?>">
            <?php endforeach; ?>
          </datalist>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-green">Search</button>
        </div>
        <?php if ($location !== ''): ?>
          <div class="col-auto">
            <a href="venues.php" class="btn btn-outline-secondary">Clear</a>
          </div>
        <?php endif; ?>
      </form>

      <div class="mt-3 pt-3 border-top d-flex flex-wrap align-items-center gap-2">
        <span class="small fw-semibold text-muted me-1">Available branch locations:</span>
        <a href="venues.php" class="btn btn-sm <?php echo $location === '' ? 'btn-green' : 'btn-outline-secondary'; ?>">All branches</a>
        <?php foreach ($locations as $l): ?>
          <?php $isActive = strtolower($location) === strtolower($l['city']); ?>
          <a href="venues.php?location=<?php echo urlencode($l['city']); ?>" class="btn btn-sm <?php echo $isActive ? 'btn-green' : 'btn-outline-secondary'; ?>">
            <?php echo htmlspecialchars($l['city']); ?> (<?php echo (int)$l['court_count']; ?>)
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <?php if (count($courts) === 0): ?>
    <div class="alert alert-light border text-center p-4">
      <h5 class="fw-bold">No pickleball courts match that location</h5>
      <p class="text-muted mb-2">Pick one of the available branch locations above or view all courts.</p>
      <a href="venues.php" class="btn btn-sm btn-green">View All Branches</a>
    </div>
  <?php else: ?>
    <p class="text-muted mb-3"><?php echo count($courts); ?> pickleball court<?php echo count($courts) === 1 ? '' : 's'; ?> found</p>
    <div class="row g-4">
      <?php foreach ($courts as $c): ?>
        <?php $imgSrc = (!empty($c['photo']) && file_exists($c['photo'])) ? $c['photo'] : 'assets/img/branch-default.jpg'; ?>
        <div class="col-12 col-md-4">
          <div class="card h-100">
            <img src="<?php echo htmlspecialchars($imgSrc); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($c['venue_name']); ?>">
            <div class="card-body">
              <span class="badge bg-success mb-2"><?php echo htmlspecialchars($c['city']); ?></span>
              <span class="badge bg-secondary mb-2">Pickleball</span>
              <h5 class="card-title fw-bold"><?php echo htmlspecialchars($c['name']); ?></h5>
              <p class="card-text small mb-1"><strong><?php echo htmlspecialchars($c['venue_name']); ?></strong></p>
              <p class="card-text small text-muted mb-2">
                <?php echo htmlspecialchars($c['address']); ?><br>
                Open <?php echo hour_label($c['opening_hour']); ?> to <?php echo ((int)$c['closing_hour'] === 24) ? '12:00 AM' : hour_label($c['closing_hour']); ?>
              </p>
              <p class="fw-bold text-success mb-0"><?php echo money($c['hourly_rate']); ?> <span class="fw-normal text-muted small">per hour</span></p>
            </div>
            <div class="card-footer bg-transparent border-0">
              <a href="court.php?id=<?php echo (int)$c['id']; ?>" class="btn btn-green btn-sm w-100">Check Times</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
