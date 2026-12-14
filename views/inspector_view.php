<?php
$fullName = $data["fullName"];
$firstName = explode(" ", trim($fullName))[0];
$hour = (int)date("G");
$greeting = ($hour < 12) ? "Good morning" : (($hour < 18) ? "Good afternoon" : "Good evening");

$view = $data["view"];
$assignments = $data["assignments"];
$profile = $data["profile"];
$openCount = (int)$data["openCount"];
$inProgressCount = (int)$data["inProgressCount"];
$signedCount = (int)$data["signedCount"];
$avgScore = $data["avgScore"];
$nextCar = $data["nextCar"];
$reportCar = $data["reportCar"];

$partNames = ["Engine", "Exhaust", "Suspension", "Brakes", "Body and paint", "Wheels and tires", "Interior", "Electronics"];
$verdicts = ["Original", "Replaced", "Modified", "Not genuine"];
$proofs = ["No proof", "Receipt", "Photo", "Receipt and photo"];
$specialtiesList = ["Engine and turbo", "Body and paint", "Suspension", "Electronics", "Imports and JDM"];
$daysList = ["Sat", "Sun", "Mon", "Tue", "Wed", "Thu"];

function inspBtnText($wf) {
    if ($wf === "inprogress") { return "Continue"; }
    if ($wf === "signed") { return "View report"; }
    return "Start inspection";
}

function inspStatusPill($wf) {
    if ($wf === "inprogress") { return '<span class="pill pill-wait">In progress</span>'; }
    if ($wf === "signed") { return '<span class="pill pill-good">Signed</span>'; }
    return '<span class="pill pill-neutral">Scheduled</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TrueSpec | Inspector Home</title>
  <link rel="stylesheet" href="css/inspector.css?v=8">
</head>
<body>

<header class="topbar">
  <div class="wrap topbar-inner">
    <a class="brand" href="inspector.php?view=overview" aria-label="TrueSpec home">
      <img class="brand-img" src="images/truespec-logo.png" alt="TrueSpec">
    </a>

    <nav class="nav" aria-label="Main menu">
      <a href="inspector.php?view=overview" class="<?php echo ($view === 'overview') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z"/></svg>
        <span>Home</span>
      </a>
      <a href="inspector.php?view=assigned" class="<?php echo ($view === 'assigned' || $view === 'report') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4h6v3H9z M6 5h12v16H6z M9 13l2 2 4-4"/></svg>
        <span>Inspections</span>
        <?php if ($openCount > 0) { ?><em class="badge"><?php echo $openCount; ?></em><?php } ?>
      </a>
      <a href="inspector.php?view=schedule" class="<?php echo ($view === 'schedule') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v14H4z M4 10h16 M8 3v4 M16 3v4"/></svg>
        <span>Schedule</span>
      </a>
      <a href="inspector.php?view=tosign" class="<?php echo ($view === 'tosign') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6z M14 3v5h5"/></svg>
        <span>To sign</span>
        <?php if ($inProgressCount > 0) { ?><em class="badge"><?php echo $inProgressCount; ?></em><?php } ?>
      </a>
      <a href="inspector.php?view=signed" class="<?php echo ($view === 'signed') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
        <span>Signed</span>
      </a>
      <a href="inspector.php?view=profile" class="<?php echo ($view === 'profile') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg>
        <span>Profile</span>
      </a>
    </nav>

    <div class="user">
      <div class="avatar"><?php echo strtoupper(substr($fullName, 0, 1)); ?></div>
      <div class="who">
        <span class="user-name"><?php echo htmlspecialchars($fullName); ?></span>
        <span class="role-badge">Inspector</span>
      </div>
      <a href="index.php?action=logout" class="btn-small">Log out</a>
    </div>
  </div>
</header>

<?php if ($view === "overview") { ?>
  <section class="hero">
    <div class="wrap hero-row">
      <div class="hero-main">
        <p class="hero-tag">Inspector home</p>
        <h1><?php echo htmlspecialchars($greeting . ", " . $firstName); ?></h1>
        <p class="hero-text">You have <?php echo $openCount; ?> cars waiting for an inspection. Check each part in person, then sign the report so buyers can trust it.</p>
        <div class="quick">
          <span>Jump to:</span>
          <button type="button" onclick="window.location.href='inspector.php?view=assigned'">Inspections</button>
          <button type="button" onclick="window.location.href='inspector.php?view=schedule'">Schedule</button>
          <button type="button" onclick="window.location.href='inspector.php?view=tosign'">Reports to sign</button>
        </div>
      </div>

      <?php if ($nextCar !== null) { ?>
        <div class="next-card">
          <p class="label-sm">Next visit</p>
          <h3><?php echo htmlspecialchars($nextCar["car_name"]); ?></h3>
          <p>
            <?php echo htmlspecialchars($nextCar["scheduled_date"] . " at " . $nextCar["scheduled_time"]); ?><br>
            <?php echo htmlspecialchars($nextCar["location"]); ?>
          </p>
          <a href="inspector.php?view=report&amp;inspection_id=<?php echo (int)$nextCar["inspection_id"]; ?>" class="btn btn-green"><?php echo inspBtnText($nextCar["workflow_status"]); ?></a>
        </div>
      <?php } ?>
    </div>
  </section>
<?php } elseif ($view === "assigned") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Inspector</p>
      <h1>Assigned inspections</h1>
      <p class="hero-text">Every car you are booked to check. Open one to start the part-by-part report.</p>
    </div>
  </section>
<?php } elseif ($view === "schedule") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Inspector</p>
      <h1>Schedule</h1>
      <p class="hero-text">Your upcoming visits, grouped by day.</p>
    </div>
  </section>
<?php } elseif ($view === "tosign") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Inspector</p>
      <h1>Reports to sign</h1>
      <p class="hero-text">Drafts you have started. Finish every part, then sign.</p>
    </div>
  </section>
<?php } elseif ($view === "signed") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Inspector</p>
      <h1>Signed reports</h1>
      <p class="hero-text">Locked reports. Buyers and sellers see your name on each one.</p>
    </div>
  </section>
<?php } elseif ($view === "profile") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Inspector</p>
      <h1>My profile</h1>
      <p class="hero-text">Your details and the days you can inspect.</p>
    </div>
  </section>
<?php } elseif ($view === "report" && $reportCar !== null) { ?>
  <?php $locked = ($reportCar["workflow_status"] === "signed"); ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Inspector</p>
      <h1>Inspection report</h1>
      <p class="hero-text"><?php echo htmlspecialchars($reportCar["car_name"] . ($locked ? " is signed and locked." : ": check every part, then sign.")); ?></p>
    </div>
  </section>
<?php } ?>

<main class="wrap content">
  <?php if ($data["message"] !== "") { ?>
    <p class="notice"><?php echo $data["message"]; ?></p>
  <?php } ?>
  <?php if ($data["error"] !== "") { ?>
    <p class="notice notice-err"><?php echo htmlspecialchars($data["error"]); ?></p>
  <?php } ?>

  <?php if ($view === "overview") { ?>
    <div class="stats">
      <div class="stat">
        <div class="stat-icon c0"><svg viewBox="0 0 24 24"><path d="M9 4h6v3H9z M6 5h12v16H6z M9 13l2 2 4-4"/></svg></div>
        <b><?php echo $openCount; ?></b>
        <span>Assigned inspections</span>
      </div>
      <div class="stat">
        <div class="stat-icon c1"><svg viewBox="0 0 24 24"><path d="M6 3h9l4 4v14H6z M14 3v5h5"/></svg></div>
        <b><?php echo $inProgressCount; ?></b>
        <span>Reports to sign</span>
      </div>
      <div class="stat">
        <div class="stat-icon c2"><svg viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg></div>
        <b><?php echo $signedCount; ?></b>
        <span>Reports signed</span>
      </div>
      <div class="stat">
        <div class="stat-icon c3"><svg viewBox="0 0 24 24"><path d="M4 20V10 M10 20V4 M16 20v-7 M22 20H2"/></svg></div>
        <b><?php echo htmlspecialchars($avgScore); ?></b>
        <span>Average originality found</span>
      </div>
    </div>

    <div class="grid">
      <section class="panel">
        <div class="panel-head">
          <h2>Upcoming visits</h2>
          <?php
          $upList = [];
          foreach ($assignments as $a) {
              if ($a["workflow_status"] !== "signed" && count($upList) < 4) {
                  $upList[] = $a;
              }
          }
          ?>
          <span class="count"><?php echo count($upList); ?> shown</span>
        </div>
        <div class="table-wrap">
          <table class="tbl">
            <tr><th>Picture</th><th>Car</th><th>Visit</th><th>Status</th><th></th></tr>
            <?php foreach ($upList as $u) { ?>
              <tr>
                <td><?php echo renderCarPhoto($conn, $u["car_id"], $u["car_name"], "listing"); ?></td>
                <td><div class="item"><?php echo htmlspecialchars($u["car_name"]); ?></div></td>
                <td class="muted"><?php echo htmlspecialchars($u["scheduled_date"] . ", " . $u["scheduled_time"]); ?></td>
                <td><?php echo inspStatusPill($u["workflow_status"]); ?></td>
                <td><a href="inspector.php?view=report&amp;inspection_id=<?php echo (int)$u["inspection_id"]; ?>" class="btn row-btn"><?php echo inspBtnText($u["workflow_status"]); ?></a></td>
              </tr>
            <?php } ?>
            <?php if (count($upList) === 0) { ?>
              <tr><td colspan="5" class="empty">No upcoming inspections assigned.</td></tr>
            <?php } ?>
          </table>
        </div>
      </section>

      <aside class="side-cards">
        <section class="panel">
          <h2>Drafts to finish</h2>
          <ul style="list-style:none">
            <?php
            $drafts = [];
            foreach ($assignments as $a) {
                if ($a["workflow_status"] === "inprogress") {
                    $drafts[] = $a;
                }
            }
            ?>
            <?php foreach ($drafts as $d) { ?>
              <li class="visit">
                <div class="visit-info">
                  <b><?php echo htmlspecialchars($d["car_name"]); ?></b>
                  <span class="muted small"><?php echo (int)$d["filled_parts"]; ?> of 8 parts checked</span>
                </div>
                <a href="inspector.php?view=report&amp;inspection_id=<?php echo (int)$d["inspection_id"]; ?>" class="btn btn-line row-btn">Continue</a>
              </li>
            <?php } ?>
            <?php if (count($drafts) === 0) { ?>
              <li class="empty">No drafts waiting. Nice.</li>
            <?php } ?>
          </ul>
        </section>

        <section class="panel">
          <h2>How we label parts</h2>
          <ul class="legend">
            <li><i class="dot d-original"></i>Original<span class="muted small" style="margin-left:auto">Factory part</span></li>
            <li><i class="dot d-replaced"></i>Replaced<span class="muted small" style="margin-left:auto">Like-for-like swap</span></li>
            <li><i class="dot d-modified"></i>Modified<span class="muted small" style="margin-left:auto">Changed from stock</span></li>
            <li><i class="dot d-fake"></i>Not genuine<span class="muted small" style="margin-left:auto">Copy of the real part</span></li>
          </ul>
        </section>
      </aside>
    </div>

  <?php } elseif ($view === "assigned" || $view === "tosign" || $view === "signed") { ?>
    <?php
    $titles = [
        "assigned" => "Assigned inspections",
        "tosign"   => "Reports to sign",
        "signed"   => "Signed reports"
    ];
    $filtered = [];
    foreach ($assignments as $a) {
        if ($view === "assigned" && $a["workflow_status"] !== "signed") { $filtered[] = $a; }
        if ($view === "tosign" && $a["workflow_status"] === "inprogress") { $filtered[] = $a; }
        if ($view === "signed" && $a["workflow_status"] === "signed") { $filtered[] = $a; }
    }
    $lastHead = ($view === "signed") ? "Originality" : "Progress";
    ?>
    <section class="panel">
      <div class="panel-head">
        <h2><?php echo $titles[$view]; ?></h2>
        <span class="count" id="inspRowCount"><?php echo count($filtered); ?> items</span>
      </div>

      <?php if ($view === "assigned") { ?>
        <div class="toolbar">
          <input type="text" id="inspSearch" placeholder="Search by car or seller" aria-label="Search" oninput="filterInspectorList()">
          <select id="inspFilter" aria-label="Filter by status" onchange="filterInspectorList()">
            <option value="">All statuses</option>
            <option value="scheduled">Scheduled</option>
            <option value="inprogress">In progress</option>
          </select>
        </div>
      <?php } ?>

      <div class="table-wrap">
        <table class="tbl" id="inspListTable">
          <thead>
            <tr><th>Picture</th><th>Car</th><th>Seller</th><th>Visit</th><th><?php echo $lastHead; ?></th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($filtered as $item) { ?>
              <?php
              $wf = $item["workflow_status"];
              $progPct = round(($item["filled_parts"] / 8) * 100);
              ?>
              <tr
                data-search="<?php echo htmlspecialchars(strtolower($item["car_name"] . " " . $item["seller_name"])); ?>"
                data-status="<?php echo htmlspecialchars($wf); ?>"
              >
                <td><?php echo renderCarPhoto($conn, $item["car_id"], $item["car_name"], "listing"); ?></td>
                <td><div class="item"><?php echo htmlspecialchars($item["car_name"]); ?></div></td>
                <td class="muted"><?php echo htmlspecialchars($item["seller_name"]); ?><br><span class="small"><?php echo htmlspecialchars($item["location"]); ?></span></td>
                <td class="muted"><?php echo htmlspecialchars($item["scheduled_date"]); ?><br><span class="small"><?php echo htmlspecialchars($item["scheduled_time"]); ?></span></td>
                <td>
                  <?php if ($view === "signed") { ?>
                    <b><?php echo (int)$item["originality"]["score"]; ?>%</b>
                  <?php } else { ?>
                    <span class="bar"><i style="width:<?php echo $progPct; ?>%"></i></span><?php echo (int)$item["filled_parts"]; ?>/8
                  <?php } ?>
                </td>
                <td><?php echo inspStatusPill($wf); ?></td>
                <td><a href="inspector.php?view=report&amp;inspection_id=<?php echo (int)$item["inspection_id"]; ?>" class="btn row-btn"><?php echo inspBtnText($wf); ?></a></td>
              </tr>
            <?php } ?>
            <?php if (count($filtered) === 0) { ?>
              <tr><td colspan="7" class="empty">Nothing here.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </section>

  <?php } elseif ($view === "schedule") { ?>
    <?php
    $grouped = [];
    foreach ($assignments as $a) {
        if ($a["workflow_status"] === "signed") { continue; }
        $dKey = $a["scheduled_date"];
        if (!isset($grouped[$dKey])) { $grouped[$dKey] = []; }
        $grouped[$dKey][] = $a;
    }
    ?>
    <section class="panel">
      <div class="panel-head">
        <h2>Your visits</h2>
        <span class="count"><?php echo $openCount; ?> visits</span>
      </div>
      <?php if (empty($grouped)) { ?>
        <p class="empty">No visits scheduled.</p>
      <?php } else { ?>
        <?php foreach ($grouped as $dayLabel => $dayVisits) { ?>
          <div class="day">
            <h3><?php echo htmlspecialchars($dayLabel); ?></h3>
            <?php foreach ($dayVisits as $dv) { ?>
              <div class="visit">
                <div class="time"><?php echo htmlspecialchars($dv["scheduled_time"]); ?></div>
                <div class="visit-info">
                  <b><?php echo htmlspecialchars($dv["car_name"]); ?></b>
                  <span class="muted small"><?php echo htmlspecialchars($dv["location"] . " · " . $dv["seller_name"] . " · " . $dv["seller_phone"]); ?></span>
                </div>
                <?php echo inspStatusPill($dv["workflow_status"]); ?>
                <a href="inspector.php?view=report&amp;inspection_id=<?php echo (int)$dv["inspection_id"]; ?>" class="btn row-btn"><?php echo inspBtnText($dv["workflow_status"]); ?></a>
              </div>
            <?php } ?>
          </div>
        <?php } ?>
      <?php } ?>
    </section>

  <?php } elseif ($view === "profile") { ?>
    <div class="grid">
      <section class="panel">
        <div class="panel-head"><h2>Partner details</h2></div>
        <form method="post" action="inspector.php?view=profile">
          <div class="two">
            <div class="field">
              <label for="p-name">Full name</label>
              <input type="text" id="p-name" value="<?php echo htmlspecialchars($fullName); ?>" disabled>
            </div>
            <div class="field">
              <label for="p-phone">Phone</label>
              <input type="tel" id="p-phone" name="phone" value="<?php echo htmlspecialchars($profile["phone"]); ?>">
            </div>
          </div>
          <div class="two">
            <div class="field">
              <label for="p-garage">Garage or workshop</label>
              <input type="text" id="p-garage" name="garage" value="<?php echo htmlspecialchars($profile["garage"]); ?>">
            </div>
            <div class="field">
              <label for="p-city">City you cover</label>
              <input type="text" id="p-city" name="city" value="<?php echo htmlspecialchars($profile["city"]); ?>">
            </div>
          </div>

          <p class="label">Specialties</p>
          <div class="checks" id="p-spec">
            <?php foreach ($specialtiesList as $sp) { ?>
              <?php $chk = in_array($sp, $profile["specialties"], true) ? "checked" : ""; ?>
              <label><input type="checkbox" name="spec[]" value="<?php echo htmlspecialchars($sp); ?>" <?php echo $chk; ?>> <?php echo htmlspecialchars($sp); ?></label>
            <?php } ?>
          </div>

          <p class="label" style="margin-top:10px">Days you can inspect</p>
          <div class="checks" id="p-days">
            <?php foreach ($daysList as $dy) { ?>
              <?php $chk = in_array($dy, $profile["days"], true) ? "checked" : ""; ?>
              <label><input type="checkbox" name="day[]" value="<?php echo htmlspecialchars($dy); ?>" <?php echo $chk; ?>> <?php echo htmlspecialchars($dy); ?></label>
            <?php } ?>
          </div>

          <button type="submit" name="save_profile" class="btn" style="margin-top:14px">Save profile</button>
        </form>
      </section>

      <aside class="side-cards">
        <section class="panel">
          <h2>Your record</h2>
          <ul class="legend">
            <li>Reports signed<b><?php echo $signedCount; ?></b></li>
            <li>Average originality found<b><?php echo htmlspecialchars($avgScore); ?></b></li>
            <li>Open inspections<b><?php echo $openCount; ?></b></li>
          </ul>
          <p class="rule">Sellers and buyers see your name next to every report you sign.</p>
        </section>
      </aside>
    </div>

  <?php } elseif ($view === "report" && $reportCar !== null) { ?>
    <?php
    $locked = ($reportCar["workflow_status"] === "signed");
    $off = $locked ? "disabled" : "";
    $partsMap = [];
    foreach ($reportCar["parts"] as $pt) {
        $partsMap[$pt["part_name"]] = $pt;
    }
    ?>
    <a href="inspector.php?view=<?php echo $locked ? 'signed' : 'assigned'; ?>" class="back">&larr; Back to inspections</a>

    <div class="report-top">
      <div>
        <h2><?php echo htmlspecialchars($reportCar["car_name"]); ?></h2>
        <p>
          Seller: <?php echo htmlspecialchars($reportCar["seller_name"]); ?> &middot;
          <?php echo htmlspecialchars($reportCar["seller_phone"]); ?> &middot;
          <?php echo htmlspecialchars($reportCar["location"]); ?> &middot;
          Visit: <?php echo htmlspecialchars($reportCar["scheduled_date"] . ", " . $reportCar["scheduled_time"]); ?>
        </p>
      </div>
      <span class="pill <?php echo $locked ? 'pill-good' : 'pill-wait'; ?>"><?php echo $locked ? 'Signed' : 'Not signed yet'; ?></span>
    </div>

    <form method="post" action="inspector.php?view=report&amp;inspection_id=<?php echo (int)$reportCar["inspection_id"]; ?>" enctype="multipart/form-data">
      <input type="hidden" name="inspection_id" value="<?php echo (int)$reportCar["inspection_id"]; ?>">

      <div class="grid">
        <div style="flex:1;min-width:0">
          <section class="panel">
            <div class="panel-head"><h2>Part by part</h2><span class="count">8 parts</span></div>
            <div class="table-wrap">
              <table class="tbl parts">
                <tr><th>Part</th><th>Seller says</th><th>Your verdict</th><th>Proof</th><th>Details</th></tr>
                <?php foreach ($partNames as $idx => $pName) { ?>
                  <?php
                  $pRow = isset($partsMap[$pName]) ? $partsMap[$pName] : [];
                  $claimVal = isset($pRow["seller_claim"]) ? $pRow["seller_claim"] : "Original";
                  $verdVal = isset($pRow["inspector_verdict"]) ? (string)$pRow["inspector_verdict"] : "";
                  $proofVal = isset($pRow["proof_level"]) ? (string)$pRow["proof_level"] : "No proof";
                  $detVal = isset($pRow["part_details"]) ? (string)$pRow["part_details"] : "";
                  ?>
                  <tr>
                    <td class="part-name"><?php echo htmlspecialchars($pName); ?></td>
                    <td class="muted"><?php echo htmlspecialchars($claimVal); ?></td>
                    <td>
                      <select name="verdict[<?php echo $idx; ?>]" id="verd_<?php echo $idx; ?>" data-claim="<?php echo htmlspecialchars($claimVal); ?>" onchange="recalcInspectorScore()" <?php echo $off; ?>>
                        <option value="">Choose...</option>
                        <?php foreach ($verdicts as $vo) { ?>
                          <option value="<?php echo $vo; ?>" <?php echo ($verdVal === $vo) ? "selected" : ""; ?>><?php echo $vo; ?></option>
                        <?php } ?>
                      </select>
                      <span class="flag" id="flag_<?php echo $idx; ?>"></span>
                    </td>
                    <td>
                      <select name="proof[<?php echo $idx; ?>]" id="proof_<?php echo $idx; ?>" onchange="recalcInspectorScore()" <?php echo $off; ?>>
                        <?php foreach ($proofs as $po) { ?>
                          <option value="<?php echo $po; ?>" <?php echo ($proofVal === $po) ? "selected" : ""; ?>><?php echo $po; ?></option>
                        <?php } ?>
                      </select>
                    </td>
                    <td>
                      <input type="text" name="details[<?php echo $idx; ?>]" value="<?php echo htmlspecialchars($detVal); ?>" placeholder="Brand, what changed" <?php echo $off; ?>>
                    </td>
                  </tr>
                <?php } ?>
              </table>
            </div>
          </section>

          <section class="panel">
            <div class="panel-head"><h2>Photos and notes</h2></div>
            <div class="field">
              <label for="photos">Photos of parts, receipts and VIN plate</label>
              <input type="file" id="photos" name="photos[]" accept="image/*" multiple <?php echo $off; ?>>
              <?php if (!empty($reportCar["photos"])) { ?>
                <div class="photo-gallery">
                  <?php foreach ($reportCar["photos"] as $ph) { ?>
                    <?php if ($ph["exists"]) { ?>
                      <img src="<?php echo htmlspecialchars($ph["path"]); ?>" alt="Inspection photo">
                    <?php } ?>
                  <?php } ?>
                </div>
                <ul class="files">
                  <?php foreach ($reportCar["photos"] as $ph) { ?>
                    <li><?php echo htmlspecialchars($ph["file_url"]); ?></li>
                  <?php } ?>
                </ul>
              <?php } ?>
            </div>
            <div class="field">
              <label for="notes">Inspector notes</label>
              <textarea id="notes" name="inspector_notes" placeholder="Anything the buyer should know" <?php echo $off; ?>><?php echo htmlspecialchars((string)$reportCar["inspector_notes"]); ?></textarea>
            </div>
          </section>
        </div>

        <aside class="side-cards">
          <section class="panel">
            <h2>Originality score</h2>
            <div class="score-num" id="inspScoreNum">0%</div>
            <div class="meter"><i id="inspScoreBar" style="width:0%"></i></div>
            <ul class="legend">
              <li><i class="dot d-original"></i>Original<b id="cntOrig">0</b></li>
              <li><i class="dot d-replaced"></i>Replaced<b id="cntRepl">0</b></li>
              <li><i class="dot d-modified"></i>Modified<b id="cntMod">0</b></li>
              <li><i class="dot d-fake"></i>Not genuine<b id="cntFake">0</b></li>
            </ul>
            <p class="rule">Original counts fully, Replaced counts half, Modified and Not genuine count zero.</p>
          </section>

          <section class="panel">
            <h2>Vehicle checks</h2>
            <div class="field">
              <label for="vin">VIN and chassis number</label>
              <select id="vin" name="vin_check" <?php echo $off; ?>>
                <option value="">Choose...</option>
                <?php foreach (["Matches papers", "Does not match"] as $vo) { ?>
                  <option value="<?php echo $vo; ?>" <?php echo ($reportCar["vin_check"] === $vo) ? "selected" : ""; ?>><?php echo $vo; ?></option>
                <?php } ?>
              </select>
            </div>
            <div class="field">
              <label for="engine">Engine number</label>
              <select id="engine" name="engine_no_check" <?php echo $off; ?>>
                <option value="">Choose...</option>
                <?php foreach (["Matches papers", "Does not match"] as $eo) { ?>
                  <option value="<?php echo $eo; ?>" <?php echo ($reportCar["engine_no_check"] === $eo) ? "selected" : ""; ?>><?php echo $eo; ?></option>
                <?php } ?>
              </select>
            </div>
            <div class="field">
              <label for="km">Odometer reading (km)</label>
              <input type="number" id="km" name="verified_odometer_km" min="0" value="<?php echo ((int)$reportCar["verified_odometer_km"] > 0) ? (int)$reportCar["verified_odometer_km"] : ''; ?>" <?php echo $off; ?>>
            </div>
            <div class="field">
              <label for="paint">Paint check</label>
              <select id="paint" name="paint_check" <?php echo $off; ?>>
                <option value="">Choose...</option>
                <?php foreach (["Factory paint everywhere", "Some panels repainted", "Full repaint"] as $po) { ?>
                  <option value="<?php echo $po; ?>" <?php echo ($reportCar["paint_check"] === $po) ? "selected" : ""; ?>><?php echo $po; ?></option>
                <?php } ?>
              </select>
            </div>
            <div class="field">
              <label for="cond">Overall condition</label>
              <select id="cond" name="overall_condition" <?php echo $off; ?>>
                <option value="">Choose...</option>
                <?php foreach (["Excellent", "Good", "Fair", "Poor"] as $co) { ?>
                  <option value="<?php echo $co; ?>" <?php echo ($reportCar["overall_condition"] === $co) ? "selected" : ""; ?>><?php echo $co; ?></option>
                <?php } ?>
              </select>
            </div>
          </section>

          <section class="panel">
            <h2>Sign off</h2>
            <?php if ($locked) { ?>
              <p class="signed-box">Signed by <?php echo htmlspecialchars($fullName); ?> on <?php echo htmlspecialchars((string)$reportCar["signed_at"]); ?>. This report is locked.</p>
            <?php } else { ?>
              <label class="tick">
                <input type="checkbox" name="confirm_checked" value="1" id="confirm">
                <span>I checked this car in person and the details in this report are correct.</span>
              </label>
              <?php if ($data["error"] !== "") { ?>
                <p class="err" id="err"><?php echo htmlspecialchars($data["error"]); ?></p>
              <?php } ?>
              <button type="submit" name="sign_report" class="btn btn-wide" id="signBtn">Sign report</button>
              <button type="submit" name="save_draft" class="btn btn-line btn-wide" id="draftBtn">Save draft</button>
            <?php } ?>
          </section>
        </aside>
      </div>
    </form>
  <?php } ?>
</main>

<div class="footer">
  <div class="wrap">TrueSpec. Every part. Every truth.</div>
</div>

<?php if ($view === "assigned") { ?>
<script>
function filterInspectorList() {
  var q = document.getElementById("inspSearch").value.trim().toLowerCase();
  var st = document.getElementById("inspFilter").value;
  var rows = document.querySelectorAll("#inspListTable tbody tr[data-search]");
  var shown = 0;
  for (var i = 0; i < rows.length; i++) {
    var r = rows[i];
    var hay = r.getAttribute("data-search") || "";
    var rSt = r.getAttribute("data-status") || "";
    if (st !== "" && rSt !== st) { r.style.display = "none"; continue; }
    if (q !== "" && hay.indexOf(q) === -1) { r.style.display = "none"; continue; }
    r.style.display = "";
    shown++;
  }
  document.getElementById("inspRowCount").textContent = shown + " items";
}
</script>
<?php } ?>

<?php if ($view === "report" && $reportCar !== null) { ?>
<script>
function recalcInspectorScore() {
  var ptsMap = { "Original": 1.0, "Replaced": 0.5, "Modified": 0.0, "Not genuine": 0.0 };
  var counts = { "Original": 0, "Replaced": 0, "Modified": 0, "Not genuine": 0 };
  var totalPts = 0;

  for (var i = 0; i < 8; i++) {
    var sel = document.getElementById("verd_" + i);
    var prf = document.getElementById("proof_" + i);
    var flg = document.getElementById("flag_" + i);
    if (!sel) { continue; }

    var v = sel.value;
    var p = prf ? prf.value : "No proof";
    var claim = sel.getAttribute("data-claim") || "";

    if (ptsMap[v] !== undefined) {
      totalPts += ptsMap[v];
      counts[v] = counts[v] + 1;
    }

    var flagsHtml = "";
    if (v !== "" && claim !== "" && v !== claim) {
      flagsHtml += '<span class="flag-bad">Different from the seller’s claim</span>';
    }
    if ((v === "Replaced" || v === "Modified") && p === "No proof") {
      flagsHtml += '<span class="flag-wait">Claimed, not proven</span>';
    }
    if (flg) { flg.innerHTML = flagsHtml; }
  }

  document.getElementById("cntOrig").textContent = counts["Original"];
  document.getElementById("cntRepl").textContent = counts["Replaced"];
  document.getElementById("cntMod").textContent = counts["Modified"];
  document.getElementById("cntFake").textContent = counts["Not genuine"];

  var pct = Math.round((totalPts / 8) * 100);
  document.getElementById("inspScoreNum").textContent = pct + "%";
  document.getElementById("inspScoreBar").style.width = pct + "%";
}
recalcInspectorScore();
</script>
<?php } ?>
</body>
</html>