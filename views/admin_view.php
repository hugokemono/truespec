<?php
$fullName = $data["fullName"];
$firstName = explode(" ", trim($fullName))[0];
$hour = (int)date("G");
$greeting = ($hour < 12) ? "Good morning" : (($hour < 18) ? "Good afternoon" : "Good evening");

$view = $data["view"];
$applications = $data["applications"];
$approvedInspectors = $data["approvedInspectors"];
$inspections = $data["inspections"];
$listings = $data["listings"];
$pendingAppCount = (int)$data["pendingAppCount"];
$unassignedInspCount = (int)$data["unassignedInspCount"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TrueSpec | Admin Home</title>
  <link rel="stylesheet" href="css/admin.css?v=8">
</head>
<body>

<header class="topbar">
  <div class="wrap topbar-inner">
    <a class="brand" href="admin.php?view=overview" aria-label="TrueSpec home">
      <img class="brand-img" src="images/truespec-logo.png" alt="TrueSpec">
    </a>

    <nav class="nav" aria-label="Main menu">
      <a href="admin.php?view=overview" class="<?php echo ($view === 'overview') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z"/></svg>
        <span>Home</span>
      </a>
      <a href="admin.php?view=applications" class="<?php echo ($view === 'applications') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg>
        <span>Applications</span>
        <?php if ($pendingAppCount > 0) { ?><em class="badge"><?php echo $pendingAppCount; ?></em><?php } ?>
      </a>
      <a href="admin.php?view=inspections" class="<?php echo ($view === 'inspections') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4h6v3H9z M6 5h12v16H6z M9 13l2 2 4-4"/></svg>
        <span>Inspections</span>
        <?php if ($unassignedInspCount > 0) { ?><em class="badge"><?php echo $unassignedInspCount; ?></em><?php } ?>
      </a>
      <a href="admin.php?view=listings" class="<?php echo ($view === 'listings') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 13l2-6h14l2 6v5H3z M3 13h18 M7 18v2 M17 18v2"/></svg>
        <span>Listings</span>
        <?php if (count($listings) > 0) { ?><em class="badge"><?php echo count($listings); ?></em><?php } ?>
      </a>
    </nav>

    <div class="user">
      <div class="avatar"><?php echo strtoupper(substr($fullName, 0, 1)); ?></div>
      <div class="who">
        <span class="user-name"><?php echo htmlspecialchars($fullName); ?></span>
        <span class="role-badge">Admin</span>
      </div>
      <a href="index.php?action=logout" class="btn-small">Log out</a>
    </div>
  </div>
</header>

<?php if ($view === "overview") { ?>
  <section class="hero">
    <div class="wrap hero-row">
      <div class="hero-main">
        <p class="hero-tag">Admin home</p>
        <h1><?php echo htmlspecialchars($greeting . ", " . $firstName); ?></h1>
        <p class="hero-text">You have <?php echo $pendingAppCount; ?> pending inspector applications and <?php echo $unassignedInspCount; ?> inspections waiting for assignment.</p>
        <div class="quick">
          <span>Jump to:</span>
          <button type="button" onclick="window.location.href='admin.php?view=applications'">Applications</button>
          <button type="button" onclick="window.location.href='admin.php?view=inspections'">Assign inspections</button>
          <button type="button" onclick="window.location.href='admin.php?view=listings'">Review listings</button>
        </div>
      </div>

      <div class="next-card">
        <p class="label-sm">Platform guard</p>
        <h3><?php echo count($approvedInspectors); ?> Approved Inspectors</h3>
        <p><?php echo count($listings); ?> active listings in queue</p>
        <a href="admin.php?view=inspections" class="btn btn-green">Assign jobs</a>
      </div>
    </div>
  </section>
<?php } elseif ($view === "applications") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Admin</p>
      <h1>Inspector applications</h1>
      <p class="hero-text">Approve or reject inspector applications before they can inspect cars.</p>
    </div>
  </section>
<?php } elseif ($view === "inspections") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Admin</p>
      <h1>Assign inspections</h1>
      <p class="hero-text">Assign approved inspectors to incoming inspection requests.</p>
    </div>
  </section>
<?php } else { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Admin</p>
      <h1>Review listings</h1>
      <p class="hero-text">Review car listings and remove fraudulent or rule-breaking ones.</p>
    </div>
  </section>
<?php } ?>

<main class="wrap content">
  <?php if ($data["message"] !== "") { ?>
    <p class="notice"><?php echo htmlspecialchars($data["message"]); ?></p>
  <?php } ?>
  <?php if ($data["error"] !== "") { ?>
    <p class="notice notice-err"><?php echo htmlspecialchars($data["error"]); ?></p>
  <?php } ?>

  <?php if ($view === "overview") { ?>
    <div class="stats">
      <div class="stat">
        <div class="stat-icon c0"><svg viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg></div>
        <b><?php echo $pendingAppCount; ?></b>
        <span>Pending applications</span>
      </div>
      <div class="stat">
        <div class="stat-icon c1"><svg viewBox="0 0 24 24"><path d="M9 4h6v3H9z M6 5h12v16H6z M9 13l2 2 4-4"/></svg></div>
        <b><?php echo $unassignedInspCount; ?></b>
        <span>Unassigned inspections</span>
      </div>
      <div class="stat">
        <div class="stat-icon c2"><svg viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg></div>
        <b><?php echo count($approvedInspectors); ?></b>
        <span>Approved inspectors</span>
      </div>
      <div class="stat">
        <div class="stat-icon c3"><svg viewBox="0 0 24 24"><path d="M3 13l2-6h14l2 6v5H3z M3 13h18 M7 18v2 M17 18v2"/></svg></div>
        <b><?php echo count($listings); ?></b>
        <span>Active listings</span>
      </div>
    </div>

    <div class="grid">
      <section class="panel">
        <div class="panel-head">
          <h2>Inspector applications</h2>
          <span class="count"><?php echo count($applications); ?> applicants</span>
        </div>
        <div class="table-wrap">
          <table class="tbl">
            <tr><th>Applicant</th><th>Specialty</th><th>Status</th><th>Action</th></tr>
            <?php foreach ($applications as $app) { ?>
              <?php
              $st = $app["application_status"];
              $isActiveApproved = ($st === "Approved" && (!isset($app["user_status"]) || $app["user_status"] === "active"));
              $pill = $isActiveApproved ? "pill-good" : (($st === "Rejected" || (isset($app["user_status"]) && $app["user_status"] === "suspended")) ? "pill-bad" : "pill-wait");
              $statusLabel = $isActiveApproved ? "Approved" : ((isset($app["user_status"]) && $app["user_status"] === "suspended") ? "Removed" : $st);
              ?>
              <tr>
                <td>
                  <b><?php echo htmlspecialchars($app["applicant_name"]); ?></b><br>
                  <span class="muted small"><?php echo htmlspecialchars($app["workshop_name"] . " · " . $app["applicant_city"]); ?></span>
                </td>
                <td class="muted small"><?php echo htmlspecialchars($app["specialty"]); ?></td>
                <td><span class="pill <?php echo $pill; ?>"><?php echo htmlspecialchars($statusLabel); ?></span></td>
                <td>
                  <?php if ($st === "Pending") { ?>
                    <form method="post" action="admin.php?view=overview" class="action-group">
                      <input type="hidden" name="application_id" value="<?php echo (int)$app["inspector_profile_id"]; ?>">
                      <input type="hidden" name="from_view" value="overview">
                      <input type="hidden" name="decision" value="Approved">
                      <button type="submit" name="decide_application" value="Approve" onclick="this.form.decision.value='Approved'" class="btn btn-green row-btn">Approve</button>
                      <button type="submit" name="decide_application" value="Reject" onclick="this.form.decision.value='Rejected'" class="btn btn-line row-btn">Reject</button>
                    </form>
                  <?php } elseif ($isActiveApproved) { ?>
                    <form method="post" action="admin.php?view=overview" class="action-group" onsubmit="return confirm('Remove this approved inspector?');">
                      <input type="hidden" name="application_id" value="<?php echo (int)$app["inspector_profile_id"]; ?>">
                      <input type="hidden" name="from_view" value="overview">
                      <button type="submit" name="remove_inspector" class="btn btn-danger row-btn">Remove</button>
                    </form>
                  <?php } else { ?>
                    <span class="muted small">Decision recorded</span>
                  <?php } ?>
                </td>
              </tr>
            <?php } ?>
            <?php if (count($applications) === 0) { ?>
              <tr><td colspan="4" class="empty">No inspector applications submitted yet.</td></tr>
            <?php } ?>
          </table>
        </div>
      </section>

      <aside class="side-cards">
        <section class="panel">
          <h2>Approved inspectors</h2>
          <ul class="side-list">
            <?php foreach ($approvedInspectors as $insp) { ?>
              <li>
                <b><?php echo htmlspecialchars($insp["full_name"]); ?></b>
                <span class="pill pill-good">Approved</span>
              </li>
            <?php } ?>
            <?php if (count($approvedInspectors) === 0) { ?>
              <li class="empty">None approved yet.</li>
            <?php } ?>
          </ul>
        </section>
      </aside>
    </div>

  <?php } elseif ($view === "applications") { ?>
    <section class="panel">
      <div class="panel-head">
        <h2>Inspector applications</h2>
        <span class="count"><?php echo count($applications); ?> total</span>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <tr><th>Applicant</th><th>Workshop &amp; City</th><th>Specialty</th><th>Status</th><th>Decision</th></tr>
          <?php foreach ($applications as $app) { ?>
            <?php
            $st = $app["application_status"];
            $isActiveApproved = ($st === "Approved" && (!isset($app["user_status"]) || $app["user_status"] === "active"));
            $pill = $isActiveApproved ? "pill-good" : (($st === "Rejected" || (isset($app["user_status"]) && $app["user_status"] === "suspended")) ? "pill-bad" : "pill-wait");
            $statusLabel = $isActiveApproved ? "Approved" : ((isset($app["user_status"]) && $app["user_status"] === "suspended") ? "Removed" : $st);
            ?>
            <tr>
              <td><b><?php echo htmlspecialchars($app["applicant_name"]); ?></b></td>
              <td class="muted small"><?php echo htmlspecialchars($app["workshop_name"] . " · " . $app["applicant_city"]); ?></td>
              <td class="muted small"><?php echo htmlspecialchars($app["specialty"]); ?></td>
              <td><span class="pill <?php echo $pill; ?>"><?php echo htmlspecialchars($statusLabel); ?></span></td>
              <td>
                <?php if ($st === "Pending") { ?>
                  <form method="post" action="admin.php?view=applications" class="action-group">
                    <input type="hidden" name="application_id" value="<?php echo (int)$app["inspector_profile_id"]; ?>">
                    <input type="hidden" name="from_view" value="applications">
                    <input type="hidden" name="decision" value="Approved">
                    <button type="submit" name="decide_application" value="Approve" onclick="this.form.decision.value='Approved'" class="btn btn-green row-btn">Approve</button>
                    <button type="submit" name="decide_application" value="Reject" onclick="this.form.decision.value='Rejected'" class="btn btn-line row-btn">Reject</button>
                  </form>
                <?php } elseif ($isActiveApproved) { ?>
                  <form method="post" action="admin.php?view=applications" class="action-group" onsubmit="return confirm('Remove this approved inspector?');">
                    <input type="hidden" name="application_id" value="<?php echo (int)$app["inspector_profile_id"]; ?>">
                    <input type="hidden" name="from_view" value="applications">
                    <button type="submit" name="remove_inspector" class="btn btn-danger row-btn">Remove</button>
                  </form>
                <?php } else { ?>
                  <span class="muted small">Decision recorded</span>
                <?php } ?>
              </td>
            </tr>
          <?php } ?>
          <?php if (count($applications) === 0) { ?>
            <tr><td colspan="5" class="empty">No inspector applications found.</td></tr>
          <?php } ?>
        </table>
      </div>
    </section>

  <?php } elseif ($view === "inspections") { ?>
    <section class="panel">
      <div class="panel-head">
        <h2>Inspection requests</h2>
        <span class="count"><?php echo count($inspections); ?> requests</span>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <tr><th>Picture</th><th>Car</th><th>Seller &amp; Location</th><th>Stage</th><th>Assigned inspector</th><th>Assign</th></tr>
          <?php foreach ($inspections as $insp) { ?>
            <?php
            $isAssigned = ((int)$insp["inspector_id"] > 0);
            $stageLabel = $isAssigned ? "Assigned" : "Submitted";
            $stagePill = $isAssigned ? "pill-good" : "pill-wait";
            ?>
            <tr>
              <td><?php echo renderCarPhoto($conn, $insp["car_id"], $insp["car_title"], "listing"); ?></td>
              <td><b><?php echo htmlspecialchars($insp["car_title"]); ?></b></td>
              <td class="muted small">
                <?php echo htmlspecialchars($insp["seller_display"]); ?><br>
                <?php echo htmlspecialchars($insp["car_location"]); ?>
              </td>
              <td><span class="pill <?php echo $stagePill; ?>"><?php echo $stageLabel; ?></span></td>
              <td><b><?php echo htmlspecialchars($insp["inspector_display"]); ?></b></td>
              <td>
                <form method="post" action="admin.php?view=inspections" class="inline-form">
                  <input type="hidden" name="inspection_id" value="<?php echo (int)$insp["inspection_id"]; ?>">
                  <select name="inspector_user_id" class="assign-select" required>
                    <option value="">Choose inspector...</option>
                    <?php foreach ($approvedInspectors as $ai) { ?>
                      <?php $sel = ((int)$insp["inspector_id"] === (int)$ai["user_id"]) ? "selected" : ""; ?>
                      <option value="<?php echo (int)$ai["user_id"]; ?>" <?php echo $sel; ?>>
                        <?php echo htmlspecialchars($ai["full_name"]); ?>
                      </option>
                    <?php } ?>
                  </select>
                  <button type="submit" name="assign_inspection" class="btn row-btn">Assign</button>
                </form>
              </td>
            </tr>
          <?php } ?>
          <?php if (count($inspections) === 0) { ?>
            <tr><td colspan="6" class="empty">No inspection requests found.</td></tr>
          <?php } ?>
        </table>
      </div>
    </section>

  <?php } else { ?>
    <section class="panel">
      <div class="panel-head">
        <h2>Listings moderation</h2>
        <span class="count" id="adminListCount"><?php echo count($listings); ?> listings</span>
      </div>

      <div class="toolbar">
        <input type="text" id="aSearch" placeholder="Search car or seller" aria-label="Search listings" oninput="filterAdminListings()">
        <select id="aFilter" aria-label="Filter listings" onchange="filterAdminListings()">
          <option value="">All statuses</option>
          <option value="Verified">Verified</option>
          <option value="Flagged">Flagged</option>
          <option value="Unverified">Unverified</option>
          <option value="Inspection Requested">Inspection Requested</option>
        </select>
      </div>

      <div class="table-wrap">
        <table class="tbl" id="adminListingsTable">
          <thead>
            <tr><th>Picture</th><th>Car</th><th>Seller &amp; Price</th><th>Status</th><th>Review note</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php foreach ($listings as $lst) { ?>
              <?php
              $mStatus = $lst["moderation_status"];
              $mPill = ($mStatus === "Verified") ? "pill-good" : (($mStatus === "Flagged") ? "pill-bad" : "pill-wait");
              ?>
              <tr
                data-search="<?php echo htmlspecialchars(strtolower($lst["car_title"] . " " . $lst["seller_display"])); ?>"
                data-status="<?php echo htmlspecialchars($mStatus); ?>"
              >
                <td><?php echo renderCarPhoto($conn, $lst["car_id"], $lst["car_title"], "listing"); ?></td>
                <td>
                  <b><?php echo htmlspecialchars($lst["car_title"]); ?></b><br>
                  <span class="muted small"><?php echo htmlspecialchars($lst["location"]); ?></span>
                </td>
                <td>
                  <b>BDT <?php echo number_format((int)$lst["price_bdt"]); ?></b><br>
                  <span class="muted small"><?php echo htmlspecialchars($lst["seller_display"]); ?></span>
                </td>
                <td><span class="pill <?php echo $mPill; ?>"><?php echo htmlspecialchars($mStatus); ?></span></td>
                <td class="muted small"><?php echo htmlspecialchars($lst["review_note"]); ?></td>
                <td>
                  <form method="post" action="admin.php?view=listings" onsubmit="return confirm('Remove this listing from active cars?');">
                    <input type="hidden" name="car_id" value="<?php echo (int)$lst["car_id"]; ?>">
                    <button type="submit" name="remove_listing" class="btn btn-danger row-btn">Remove listing</button>
                  </form>
                </td>
              </tr>
            <?php } ?>
            <?php if (count($listings) === 0) { ?>
              <tr><td colspan="6" class="empty">No listings found.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php } ?>
</main>

<div class="footer">
  <div class="wrap">&copy; TrueSpec. Every part. Every truth.</div>
</div>

<?php if ($view === "listings") { ?>
<script>
function filterAdminListings() {
  var q = document.getElementById("aSearch").value.trim().toLowerCase();
  var st = document.getElementById("aFilter").value;
  var rows = document.querySelectorAll("#adminListingsTable tbody tr[data-search]");
  var shown = 0;

  for (var i = 0; i < rows.length; i++) {
    var r = rows[i];
    var hay = r.getAttribute("data-search") || "";
    var rowSt = r.getAttribute("data-status") || "";
    if (st !== "" && rowSt !== st) { r.style.display = "none"; continue; }
    if (q !== "" && hay.indexOf(q) === -1) { r.style.display = "none"; continue; }
    r.style.display = "";
    shown++;
  }

  document.getElementById("adminListCount").textContent = shown + " listings";
}
</script>
<?php } ?>
</body>
</html>