<?php
require_once 'connect.php';

$pid = pickleball_id($conn);
$today = date('Y-m-d');
$nowTime = date('H:i:s');

// Featured Pickleball courts (3)
$sqlCourts = "SELECT TOP 3 c.id, c.name, c.hourly_rate, v.name AS venue_name, v.city, v.photo
              FROM courts c
              JOIN venues v ON v.id = c.venue_id
              WHERE c.is_active = 1 AND c.sport_id = ?
              ORDER BY c.id";
$resCourts = sqlsrv_query($conn, $sqlCourts, array($pid));
$featured = [];
while ($row = sqlsrv_fetch_array($resCourts, SQLSRV_FETCH_ASSOC)) {
    $featured[] = $row;
}

// Upcoming Open Plays (3)
$sqlPlays = "SELECT TOP 3 o.*, v.name AS venue_name, v.city,
                    o.max_slots - COALESCE((SELECT SUM(r.slots) FROM open_play_registrations r WHERE r.open_play_id = o.id AND r.status = 'joined'), 0) AS slots_left
             FROM open_plays o
             JOIN venues v ON v.id = o.venue_id
             WHERE (o.play_date > ? OR (o.play_date = ? AND o.end_time > ?))
               AND o.sport_id = ?
             ORDER BY o.play_date, o.start_time";
$resPlays = sqlsrv_query($conn, $sqlPlays, array($today, $today, $nowTime, $pid));
$plays = [];
while ($row = sqlsrv_fetch_array($resPlays, SQLSRV_FETCH_ASSOC)) {
    $plays[] = $row;
}

// Branches list
$resBranches = sqlsrv_query($conn, "SELECT id, name, city, address FROM venues ORDER BY city");
$branches = [];
while ($row = sqlsrv_fetch_array($resBranches, SQLSRV_FETCH_ASSOC)) {
    $branches[] = $row;
}

$pageTitle = 'Home';
$activeNav = 'home';
include 'header.php';
?>

<!-- Hero Section (Bootstrap Grid + Court Background Image) -->
<header id="home" class="hero-wrap border-bottom py-5">
  <div class="container py-3">
    <div class="row align-items-center gy-4">
      <div class="col-12 col-lg-7 text-white">
        <h1 class="display-5 fw-bold">Book a pickleball court across Cavite.</h1>
        <p class="lead my-3">
          Reserve courts by the hour or join open play sessions at any Play Together branch in Silang, Dasmarinas, Imus, Bacoor, or Trece.
        </p>
        <div class="d-flex gap-2 flex-wrap">
          <a href="venues.php" class="btn btn-green btn-lg">Book a Court</a>
          <a href="openplays.php" class="btn btn-outline-light btn-lg">Join Open Play</a>
        </div>
        <div class="row mt-4 pt-3 border-top border-light border-opacity-25 small">
          <div class="col-4"><strong>5 Branches</strong><br>Cavite wide</div>
          <div class="col-4"><strong>Hourly Rentals</strong><br>Live open slots</div>
          <div class="col-4"><strong>Open Daily</strong><br>6:00 AM - 11:00 PM</div>
        </div>
      </div>

      <div class="col-12 col-lg-5">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title fw-bold text-success">Browse by Branch</h5>
            <p class="card-text small text-muted mb-3">Pick a branch location to view courts and open time slots.</p>
            <div class="list-group">
              <?php foreach ($branches as $b): ?>
                <a href="venues.php?location=<?php echo urlencode($b['city']); ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                  <strong><?php echo htmlspecialchars($b['city']); ?></strong>
                  <span class="small text-muted"><?php echo htmlspecialchars($b['address']); ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- Upcoming Open Plays -->
<section id="openplays" class="py-5">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
      <div>
        <h2 class="fw-bold mb-1">Open Plays This Week</h2>
        <p class="text-muted mb-0">Join rotating doubles and skill-matched pickleball games.</p>
      </div>
      <a href="openplays.php" class="btn btn-outline-green btn-sm">See All Open Plays</a>
    </div>

    <?php if (count($plays) === 0): ?>
      <div class="alert alert-light border">No upcoming open plays are scheduled right now.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($plays as $p): ?>
          <?php $left = max(0, (int)$p['slots_left']); ?>
          <div class="col-12 col-md-4">
            <div class="card h-100">
              <div class="card-body">
                <span class="badge bg-success mb-2">Pickleball</span>
                <span class="badge bg-secondary mb-2"><?php echo htmlspecialchars(ucfirst($p['skill_level'])); ?></span>
                <h5 class="card-title fw-bold"><?php echo htmlspecialchars($p['title']); ?></h5>
                <p class="card-text text-secondary small mb-2">
                  <?php echo htmlspecialchars($p['venue_name']); ?> (<?php echo (int)$p['courts_used']; ?> court<?php echo (int)$p['courts_used'] > 1 ? 's' : ''; ?>)<br>
                  <strong><?php echo date_label($p['play_date']); ?></strong><br>
                  <?php echo time_label($p['start_time']) . ' to ' . time_label($p['end_time']); ?>
                </p>
                <p class="fw-bold text-success mb-1"><?php echo money($p['price']); ?> <span class="fw-normal text-muted small">per slot</span></p>
                <p class="small text-muted mb-0"><?php echo $left > 0 ? $left . ' slots left' : 'Full'; ?></p>
              </div>
              <div class="card-footer bg-transparent border-0">
                <a href="openplays.php?date=<?php echo urlencode($p['play_date']); ?>#play-<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-green w-100">Join Game</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Featured Pickleball Courts -->
<section id="courts" class="py-5 bg-white border-top border-bottom">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
      <div>
        <h2 class="fw-bold mb-1">Featured Pickleball Courts</h2>
        <p class="text-muted mb-0">Book a court by the hour across our Cavite locations.</p>
      </div>
      <a href="venues.php" class="btn btn-outline-green btn-sm">Browse All Courts</a>
    </div>

    <div class="row g-4">
      <?php foreach ($featured as $c): ?>
        <?php $imgSrc = (!empty($c['photo']) && file_exists($c['photo'])) ? $c['photo'] : 'assets/img/branch-default.jpg'; ?>
        <div class="col-12 col-md-4">
          <div class="card h-100">
            <img src="<?php echo htmlspecialchars($imgSrc); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($c['venue_name']); ?>">
            <div class="card-body">
              <span class="badge bg-success mb-2"><?php echo htmlspecialchars($c['city']); ?></span>
              <h5 class="card-title fw-bold"><?php echo htmlspecialchars($c['name']); ?></h5>
              <p class="card-text text-secondary small mb-2"><?php echo htmlspecialchars($c['venue_name']); ?></p>
              <p class="fw-bold text-success mb-0"><?php echo money($c['hourly_rate']); ?> <span class="fw-normal text-muted small">per hour</span></p>
            </div>
            <div class="card-footer bg-transparent border-0">
              <a href="court.php?id=<?php echo (int)$c['id']; ?>" class="btn btn-sm btn-outline-green w-100">Check Times</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- How It Works (Bootstrap Accordion from Class Lesson) -->
<section id="faq" class="py-5">
  <div class="container">
    <div class="text-center mb-4">
      <h2 class="fw-bold">How It Works</h2>
      <p class="text-muted">Quick guide to booking courts and joining open plays.</p>
    </div>
    <div class="row justify-content-center">
      <div class="col-12 col-lg-8">
        <div class="accordion" id="faqAccordion">
          <div class="accordion-item">
            <h2 class="accordion-header" id="headingOne">
              <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                1. Pick a Branch Location &amp; Check Hourly Availability
              </button>
            </h2>
            <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#faqAccordion">
              <div class="accordion-body">
                Search by location across Silang, Dasmarinas, Imus, Bacoor, or Trece, select a court, pick your date, and reserve open hourly slots.
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="headingTwo">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                2. Join Drop-In Open Plays
              </button>
            </h2>
            <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#faqAccordion">
              <div class="accordion-body">
                View upcoming sessions grouped by date or branch, see registered players, and reserve one or multiple slots right away.
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="headingThree">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                3. Track Bookings &amp; View Receipts
              </button>
            </h2>
            <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#faqAccordion">
              <div class="accordion-body">
                Manage upcoming reservations or view your past bookings and receipts anytime in My Plays. Payment is collected on arrival at the branch.
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include 'footer.php'; ?>
