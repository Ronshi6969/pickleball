<?php
require_once __DIR__ . '/auth.php';

$today = date('Y-m-d');

$r1 = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM courts WHERE venue_id = ? AND sport_id = ? AND is_active = 1", array($vid, $pid)), SQLSRV_FETCH_ASSOC);
$r2 = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM bookings b JOIN courts c ON c.id = b.court_id WHERE c.venue_id = ? AND c.sport_id = ? AND b.status = 'confirmed' AND b.booking_date >= ?", array($vid, $pid, $today)), SQLSRV_FETCH_ASSOC);
$r3 = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM open_plays WHERE venue_id = ? AND sport_id = ? AND play_date >= ?", array($vid, $pid, $today)), SQLSRV_FETCH_ASSOC);
$r4 = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COALESCE(SUM(r.slots), 0) AS cnt FROM open_play_registrations r JOIN open_plays o ON o.id = r.open_play_id WHERE o.venue_id = ? AND o.sport_id = ? AND o.play_date >= ? AND r.status = 'joined'", array($vid, $pid, $today)), SQLSRV_FETCH_ASSOC);

$branchImg = (!empty($venue['photo']) && file_exists('../' . $venue['photo'])) ? ('../' . $venue['photo']) : '../assets/img/branch-default.jpg';

$basePath = '../';
$pageTitle = 'Manager';
$activeNav = 'manager';
$mnav = 'index';
include __DIR__ . '/../header.php';
include __DIR__ . '/nav.php';
?>

<!-- Active Branch Banner (photo on the left, details on the right) -->
<section class="bg-white border-bottom py-4">
  <div class="container">
    <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
      <img src="<?php echo htmlspecialchars($branchImg); ?>" alt="<?php echo htmlspecialchars($venue['name']); ?>" class="branch-thumb">
      <div>
        <span class="badge bg-success mb-2"><?php echo htmlspecialchars($venue['city']); ?> Branch</span>
        <h1 class="h3 fw-bold mb-1"><?php echo htmlspecialchars($venue['name']); ?></h1>
        <p class="text-muted mb-3"><?php echo htmlspecialchars($venue['address']); ?></p>
        <a href="venue.php" class="btn btn-sm btn-green">Edit Branch &amp; Photo</a>
      </div>
    </div>
  </div>
</section>

<div class="container py-4">
  <!-- Stats Row -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card text-center p-3">
        <div class="h2 fw-bold text-success mb-0"><?php echo (int)$r1['cnt']; ?></div>
        <div class="small text-muted">Active courts</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-center p-3">
        <div class="h2 fw-bold text-success mb-0"><?php echo (int)$r2['cnt']; ?></div>
        <div class="small text-muted">Upcoming rentals</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-center p-3">
        <div class="h2 fw-bold text-success mb-0"><?php echo (int)$r3['cnt']; ?></div>
        <div class="small text-muted">Upcoming open plays</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-center p-3">
        <div class="h2 fw-bold text-success mb-0"><?php echo (int)$r4['cnt']; ?></div>
        <div class="small text-muted">Open play slots taken</div>
      </div>
    </div>
  </div>

  <!-- All Branches Quick Switcher -->
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h2 class="h4 fw-bold mb-0">All Play Together Branches</h2>
    <a href="venue.php#add-branch" class="btn btn-sm btn-outline-green">+ Add Branch</a>
  </div>
  <div class="row g-3 mb-4">
    <?php foreach ($branches as $b): ?>
      <?php
      $bid = (int)$b['id'];
      $isCur = ($bid === $vid);
      $rc = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM courts WHERE venue_id = ? AND sport_id = ? AND is_active = 1", array($bid, $pid)), SQLSRV_FETCH_ASSOC);
      ?>
      <div class="col-12 col-sm-6 col-lg">
        <div class="card h-100 <?php echo $isCur ? 'border-success bg-light' : ''; ?>">
          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge <?php echo $isCur ? 'bg-success' : 'bg-secondary'; ?>"><?php echo $isCur ? 'Active' : 'Branch'; ?></span>
              <span class="small text-muted"><?php echo (int)$rc['cnt']; ?> court<?php echo (int)$rc['cnt'] === 1 ? '' : 's'; ?></span>
            </div>
            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($b['city']); ?></h5>
            <p class="small text-muted mb-3 flex-grow-1"><?php echo htmlspecialchars($b['address']); ?></p>
            <form method="POST" action="index.php">
              <input type="hidden" name="switch_branch_id" value="<?php echo $bid; ?>">
              <button type="submit" class="btn btn-sm w-100 <?php echo $isCur ? 'btn-green' : 'btn-outline-secondary'; ?>">
                <?php echo $isCur ? 'Selected' : 'Manage ' . htmlspecialchars($b['city']); ?>
              </button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Quick Links Grid -->
  <div class="row g-3">
    <div class="col-12 col-md-3">
      <a href="openplays.php" class="card h-100 text-decoration-none">
        <div class="card-body">
          <h5 class="card-title fw-bold text-success">Manage Open Plays</h5>
          <p class="card-text small text-muted">Create, edit and delete pickleball sessions. View player rosters.</p>
        </div>
      </a>
    </div>
    <div class="col-12 col-md-3">
      <a href="courts.php" class="card h-100 text-decoration-none">
        <div class="card-body">
          <h5 class="card-title fw-bold text-success">Manage Courts</h5>
          <p class="card-text small text-muted">Add pickleball courts, set hourly rates, show or hide courts.</p>
        </div>
      </a>
    </div>
    <div class="col-12 col-md-3">
      <a href="blocks.php" class="card h-100 text-decoration-none">
        <div class="card-body">
          <h5 class="card-title fw-bold text-success">Block Out Hours</h5>
          <p class="card-text small text-muted">Close courts temporarily for maintenance or holidays.</p>
        </div>
      </a>
    </div>
    <div class="col-12 col-md-3">
      <a href="bookings.php" class="card h-100 text-decoration-none">
        <div class="card-body">
          <h5 class="card-title fw-bold text-success">Court Rentals</h5>
          <p class="card-text small text-muted">Create rentals and monitor or cancel player bookings.</p>
        </div>
      </a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
