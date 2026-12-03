<?php $mnav = isset($mnav) ? $mnav : ''; ?>
<div class="bg-white border-bottom py-2">
  <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
    <ul class="nav nav-pills gap-1">
      <li class="nav-item"><a class="nav-link py-1 px-3 <?php echo $mnav === 'index' ? 'active bg-success' : 'text-success'; ?>" href="index.php">Overview</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 <?php echo $mnav === 'openplays' ? 'active bg-success' : 'text-success'; ?>" href="openplays.php">Open Plays</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 <?php echo $mnav === 'courts' ? 'active bg-success' : 'text-success'; ?>" href="courts.php">Courts</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 <?php echo $mnav === 'blocks' ? 'active bg-success' : 'text-success'; ?>" href="blocks.php">Blocked Hours</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 <?php echo $mnav === 'bookings' ? 'active bg-success' : 'text-success'; ?>" href="bookings.php">Rentals</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 <?php echo $mnav === 'venue' ? 'active bg-success' : 'text-success'; ?>" href="venue.php">Branch Details</a></li>
    </ul>

    <form method="POST" action="<?php echo htmlspecialchars(basename($_SERVER['PHP_SELF'])); ?>" class="d-flex align-items-center gap-2">
      <label for="switch_branch_id" class="small fw-semibold text-muted mb-0">Branch:</label>
      <select id="switch_branch_id" name="switch_branch_id" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
        <?php foreach ($branches as $b): ?>
          <option value="<?php echo (int)$b['id']; ?>" <?php echo (int)$b['id'] === $vid ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($b['city'] . ' - ' . $b['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
</div>
