<?php
$fullName = $data["fullName"];
$firstName = explode(" ", trim($fullName))[0];
$hour = (int)date("G");
$greeting = ($hour < 12) ? "Good morning" : (($hour < 18) ? "Good afternoon" : "Good evening");

$view = $data["view"];
$cars = $data["cars"];
$visits = $data["visits"];
$featuredCar = $data["featuredCar"];
$detailCar = $data["detailCar"];

$isBrowseActive = ($view === "browse" || $view === "detail");
$isVisitsActive = ($view === "visits" || $view === "book");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TrueSpec | Buyer Home</title>
  <link rel="stylesheet" href="css/buyer.css?v=9">
</head>
<body>

<header class="topbar">
  <div class="wrap topbar-inner">
    <a class="brand" href="buyer.php?view=overview" aria-label="TrueSpec home">
      <img class="brand-img" src="images/truespec-logo.png" alt="TrueSpec">
    </a>

    <nav class="nav" aria-label="Main menu">
      <a href="buyer.php?view=overview" class="<?php echo ($view === 'overview') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z"/></svg>
        <span>Home</span>
      </a>
      <a href="buyer.php?view=browse" class="<?php echo $isBrowseActive ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 13l2-6h14l2 6v5H3z M3 13h18 M7 18v2 M17 18v2"/></svg>
        <span>Browse</span>
        <?php if (count($cars) > 0) { ?><em class="badge"><?php echo count($cars); ?></em><?php } ?>
      </a>
      <a href="buyer.php?view=visits" class="<?php echo $isVisitsActive ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v14H4z M4 10h16 M8 3v4 M16 3v4"/></svg>
        <span>Visits</span>
        <?php if (count($visits) > 0) { ?><em class="badge"><?php echo count($visits); ?></em><?php } ?>
      </a>
    </nav>

    <div class="user">
      <div class="avatar"><?php echo strtoupper(substr($fullName, 0, 1)); ?></div>
      <div class="who">
        <span class="user-name"><?php echo htmlspecialchars($fullName); ?></span>
        <span class="role-badge">Buyer</span>
      </div>
      <a href="index.php?action=logout" class="btn-small">Log out</a>
    </div>
  </div>
</header>

<?php if ($view === "overview") { ?>
  <section class="hero">
    <div class="wrap hero-row">
      <div class="hero-main">
        <p class="hero-tag">Buyer home</p>
        <h1><?php echo htmlspecialchars($greeting . ", " . $firstName); ?></h1>
        <p class="hero-text">Browse <?php echo count($cars); ?> live cars, compare seller claims against inspector verdicts, and book a visit when a car fits.</p>
        <div class="quick">
          <span>Jump to:</span>
          <button type="button" onclick="window.location.href='buyer.php?view=browse'">Browse cars</button>
          <button type="button" onclick="window.location.href='buyer.php?view=visits'">Book a visit</button>
        </div>
      </div>

      <?php if ($featuredCar !== null) { ?>
        <div class="next-card">
          <p class="label-sm">Featured verified car</p>
          <h3><?php echo htmlspecialchars($featuredCar["model_year"] . " " . $featuredCar["brand"] . " " . $featuredCar["model"]); ?></h3>
          <p>
            BDT <?php echo number_format((int)$featuredCar["price_bdt"]); ?> &middot; <?php echo (int)$featuredCar["originality"]["score"]; ?>% originality<br>
            <?php echo htmlspecialchars($featuredCar["location"]); ?>
          </p>
          <a href="buyer.php?view=detail&amp;car_id=<?php echo (int)$featuredCar["car_id"]; ?>" class="btn btn-green">Inspect report</a>
        </div>
      <?php } ?>
    </div>
  </section>
<?php } elseif ($view === "browse") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Buyer</p>
      <h1>Browse cars</h1>
      <p class="hero-text">Live listings with filterable specs and inspector-backed Originality Reports.</p>
    </div>
  </section>
<?php } elseif ($view === "detail" && $detailCar !== null) { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Buyer</p>
      <h1><?php echo htmlspecialchars($detailCar["model_year"] . " " . $detailCar["brand"] . " " . $detailCar["model"]); ?></h1>
      <p class="hero-text">Full Originality Report, part proof breakdown, and visit booking.</p>
    </div>
  </section>
<?php } else { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Buyer</p>
      <h1>Book a visit</h1>
      <p class="hero-text">Book an inspection visit or test drive and track your requests.</p>
    </div>
  </section>
<?php } ?>

<main class="wrap content">
  <?php if ($data["message"] !== "") { ?>
    <p class="notice"><?php echo htmlspecialchars($data["message"]); ?></p>
  <?php } ?>

  <?php if ($view === "overview") { ?>
    <div class="stats">
      <div class="stat">
        <div class="stat-icon c0"><svg viewBox="0 0 24 24"><path d="M3 13l2-6h14l2 6v5H3z M3 13h18 M7 18v2 M17 18v2"/></svg></div>
        <b><?php echo count($cars); ?></b>
        <span>Live cars available</span>
      </div>
      <div class="stat">
        <div class="stat-icon c1"><svg viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg></div>
        <b><?php echo (int)$data["verifiedCount"]; ?></b>
        <span>Verified by TrueSpec</span>
      </div>
      <div class="stat">
        <div class="stat-icon c2"><svg viewBox="0 0 24 24"><path d="M4 6h16v14H4z M4 10h16 M8 3v4 M16 3v4"/></svg></div>
        <b><?php echo count($visits); ?></b>
        <span>Booked visits</span>
      </div>
      <div class="stat">
        <div class="stat-icon c3"><svg viewBox="0 0 24 24"><path d="M4 20V10 M10 20V4 M16 20v-7 M22 20H2"/></svg></div>
        <b><?php echo htmlspecialchars($data["avgScore"]); ?></b>
        <span>Average originality</span>
      </div>
    </div>

    <div class="grid">
      <section class="panel">
        <div class="panel-head">
          <h2>Live listings</h2>
          <span class="count"><?php echo min(4, count($cars)); ?> shown</span>
        </div>
        <div class="table-wrap">
          <table class="tbl">
            <tr><th class="pic-col">Picture</th><th>Car</th><th>Price</th><th>Originality</th><th>Status</th><th></th></tr>
            <?php
            $shown = 0;
            foreach ($cars as $c) {
                if ($shown === 4) { break; }
                $shown++;
                $score = (int)$c["originality"]["score"];
                $pillClass = ($c["listing_status"] === "Verified") ? "pill-good" : "pill-wait";
                $badgeText = ($c["listing_status"] === "Verified") ? "Verified by TrueSpec" : htmlspecialchars($c["listing_status"]);
            ?>
              <tr>
                <td class="pic-col"><?php echo renderCarPhoto($conn, $c["car_id"], $c["brand"] . " " . $c["model"], "listing"); ?></td>
                <td>
                  <div class="item"><?php echo htmlspecialchars($c["model_year"] . " " . $c["brand"] . " " . $c["model"]); ?></div>
                  <span class="muted small"><?php echo htmlspecialchars($c["location"]); ?></span>
                </td>
                <td><b>BDT <?php echo number_format((int)$c["price_bdt"]); ?></b></td>
                <td><span class="bar"><i style="width:<?php echo $score; ?>%"></i></span><?php echo $score; ?>%</td>
                <td><span class="pill <?php echo $pillClass; ?>"><?php echo $badgeText; ?></span></td>
                <td><a href="buyer.php?view=detail&amp;car_id=<?php echo (int)$c["car_id"]; ?>" class="btn row-btn">Details</a></td>
              </tr>
            <?php } ?>
            <?php if (count($cars) === 0) { ?>
              <tr><td colspan="6" class="empty">No live cars available right now.</td></tr>
            <?php } ?>
          </table>
        </div>
      </section>

      <aside class="side-cards">
        <section class="panel">
          <h2>Recent visits</h2>
          <ul class="visit-list">
            <?php foreach ($visits as $v) { ?>
              <?php
              $vLabel = trim(($v["model_year"] ? $v["model_year"] . " " : "") . ($v["brand"] ? $v["brand"] . " " . $v["model"] : "Car #" . $v["car_id"]));
              $vPill = ($v["status"] === "Confirmed") ? "pill-good" : (($v["status"] === "Declined") ? "pill-bad" : (($v["status"] === "Completed") ? "pill-neutral" : "pill-wait"));
              ?>
              <li class="visit-row">
                <div class="visit-info">
                  <b><?php echo htmlspecialchars($vLabel); ?></b>
                  <span class="muted small"><?php echo htmlspecialchars($v["visit_date"] . " · " . $v["visit_time"] . " · " . $v["visit_type"]); ?></span>
                </div>
                <span class="pill <?php echo $vPill; ?>"><?php echo htmlspecialchars($v["status"]); ?></span>
              </li>
            <?php } ?>
            <?php if (count($visits) === 0) { ?>
              <li class="empty">No visits booked yet.</li>
            <?php } ?>
          </ul>
          <a href="buyer.php?view=visits" class="btn btn-line btn-wide">Book or view visits</a>
        </section>

        <section class="panel">
          <h2>Part labels</h2>
          <ul class="legend">
            <li><i class="dot d-original"></i>Original<span class="muted small" style="margin-left:auto">1.0 pt</span></li>
            <li><i class="dot d-replaced"></i>Replaced<span class="muted small" style="margin-left:auto">0.5 pt</span></li>
            <li><i class="dot d-modified"></i>Modified<span class="muted small" style="margin-left:auto">0.0 pt</span></li>
            <li><i class="dot d-fake"></i>Not genuine<span class="muted small" style="margin-left:auto">0.0 pt</span></li>
          </ul>
        </section>
      </aside>
    </div>

  <?php } elseif ($view === "browse") { ?>
    <?php
    $brands = [];
    foreach ($cars as $c) {
        if (!in_array($c["brand"], $brands, true)) {
            $brands[] = $c["brand"];
        }
    }
    ?>
    <section class="panel">
      <div class="panel-head">
        <h2>Search and filter live cars</h2>
        <span class="count" id="browseCount"><?php echo count($cars); ?> cars</span>
      </div>

      <div class="toolbar">
        <input type="text" id="bSearch" placeholder="Search brand or model (e.g. Supra, M3)" oninput="filterBuyerCars()">
        <select id="bBrand" onchange="filterBuyerCars()">
          <option value="">All brands</option>
          <?php foreach ($brands as $br) { ?>
            <option value="<?php echo htmlspecialchars($br); ?>"><?php echo htmlspecialchars($br); ?></option>
          <?php } ?>
        </select>
        <select id="bVerify" onchange="filterBuyerCars()">
          <option value="">Verified &amp; Unverified</option>
          <option value="verified">Verified only</option>
          <option value="unverified">Unverified only</option>
        </select>
        <select id="bStyle" onchange="filterBuyerCars()">
          <option value="">All originality levels</option>
          <option value="mostly-original">Mostly Original (70%+)</option>
          <option value="heavily-modified">Heavily Modified (&lt; 70%)</option>
        </select>
        <input type="number" id="bMaxPrice" placeholder="Max price (BDT)" min="0" oninput="filterBuyerCars()">
        <input type="number" id="bMinYear" placeholder="Min year" min="1950" max="2030" oninput="filterBuyerCars()">
        <select id="bSort" onchange="filterBuyerCars()">
          <option value="score-desc">Sort: Originality (high-low)</option>
          <option value="price-asc">Sort: Price (low-high)</option>
          <option value="price-desc">Sort: Price (high-low)</option>
          <option value="year-desc">Sort: Year (newest)</option>
        </select>
      </div>

      <div class="table-wrap">
        <table class="tbl" id="browseTable">
          <thead>
            <tr><th class="pic-col">Picture</th><th>Car</th><th>Price</th><th>Year / Mileage</th><th>Originality</th><th>Verification</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($cars as $c) { ?>
              <?php
              $score = (int)$c["originality"]["score"];
              $isVerified = ($c["listing_status"] === "Verified") ? "1" : "0";
              $pillClass = ($c["listing_status"] === "Verified") ? "pill-good" : "pill-wait";
              $badgeText = ($c["listing_status"] === "Verified") ? "Verified by TrueSpec" : htmlspecialchars($c["listing_status"]);
              ?>
              <tr
                data-name="<?php echo htmlspecialchars(strtolower($c["brand"] . " " . $c["model"])); ?>"
                data-brand="<?php echo htmlspecialchars($c["brand"]); ?>"
                data-verified="<?php echo $isVerified; ?>"
                data-score="<?php echo $score; ?>"
                data-price="<?php echo (int)$c["price_bdt"]; ?>"
                data-year="<?php echo (int)$c["model_year"]; ?>"
              >
                <td class="pic-col"><?php echo renderCarPhoto($conn, $c["car_id"], $c["brand"] . " " . $c["model"], "listing"); ?></td>
                <td>
                  <div class="item"><?php echo htmlspecialchars($c["model_year"] . " " . $c["brand"] . " " . $c["model"]); ?></div>
                  <span class="muted small"><?php echo htmlspecialchars($c["location"]); ?></span>
                </td>
                <td><b>BDT <?php echo number_format((int)$c["price_bdt"]); ?></b></td>
                <td class="muted"><?php echo (int)$c["model_year"]; ?><br><span class="small"><?php echo number_format((int)$c["mileage_km"]); ?> km</span></td>
                <td><span class="bar"><i style="width:<?php echo $score; ?>%"></i></span><?php echo $score; ?>%</td>
                <td><span class="pill <?php echo $pillClass; ?>"><?php echo $badgeText; ?></span></td>
                <td>
                  <a href="buyer.php?view=detail&amp;car_id=<?php echo (int)$c["car_id"]; ?>" class="btn row-btn">View report</a>
                  <a href="buyer.php?view=book&amp;car_id=<?php echo (int)$c["car_id"]; ?>" class="btn btn-line row-btn">Book visit</a>
                </td>
              </tr>
            <?php } ?>
            <?php if (count($cars) === 0) { ?>
              <tr><td colspan="7" class="empty">No live cars found.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </section>

  <?php } elseif ($view === "detail" && $detailCar !== null) { ?>
    <?php
    $orig = $detailCar["originality"];
    $score = (int)$orig["score"];
    $insp = $detailCar["inspection"];
    ?>
    <a href="buyer.php?view=browse" class="back">&larr; Back to live cars</a>

    <div class="report-top">
      <div class="report-top-info">
        <h2><?php echo htmlspecialchars($detailCar["model_year"] . " " . $detailCar["brand"] . " " . $detailCar["model"] . " · BDT " . number_format((int)$detailCar["price_bdt"])); ?></h2>
        <p class="muted small">
          <?php echo htmlspecialchars($detailCar["location"]); ?> &middot;
          <?php echo number_format((int)$detailCar["mileage_km"]); ?> km &middot;
          Seller: <?php echo htmlspecialchars($detailCar["seller_name"]); ?>
          <?php if ($data["confirmedVisitForDetail"] && $detailCar["seller_phone"] !== "") { ?>
            &middot; Phone: <b><?php echo htmlspecialchars($detailCar["seller_phone"]); ?></b> (visit confirmed)
          <?php } else { ?>
            &middot; <span class="muted small">Phone hidden until a visit is confirmed</span>
          <?php } ?>
        </p>

        <div class="photo-strip">
          <?php if (!empty($detailCar["photos"])) { ?>
            <?php foreach ($detailCar["photos"] as $idx => $ph) { ?>
              <?php if ($ph["exists"]) { ?>
                <img class="<?php echo ($idx === 0) ? 'car-photo-hero' : 'car-photo-sub'; ?>" src="<?php echo htmlspecialchars($ph["path"]); ?>" alt="Car photo">
              <?php } else { ?>
                <span class="photo-chip"><?php echo htmlspecialchars($ph["file_url"]); ?></span>
              <?php } ?>
            <?php } ?>
          <?php } else { ?>
            <span class="no-pic">No picture available</span>
          <?php } ?>
        </div>
      </div>

      <a href="buyer.php?view=book&amp;car_id=<?php echo (int)$detailCar["car_id"]; ?>" class="btn btn-green">Book a visit</a>
    </div>

    <div class="grid">
      <div style="flex:1;min-width:0">
        <section class="panel">
          <div class="panel-head"><h2>Verification status</h2></div>
          <?php if ($detailCar["verified"]) { ?>
            <p class="signed-box">
              Verified by TrueSpec
              <?php if ($detailCar["inspector_name"] !== "") { ?> &middot; Inspector: <?php echo htmlspecialchars($detailCar["inspector_name"]); ?><?php } ?>
              <?php if ($insp && !empty($insp["signed_at"])) { ?> &middot; Date: <?php echo htmlspecialchars($insp["signed_at"]); ?><?php } ?>
            </p>
          <?php } else { ?>
            <p class="unverified-box">Unverified listing: no signed inspector report yet. Seller checklist is shown as claimed.</p>
          <?php } ?>
        </section>

        <section class="panel">
          <div class="panel-head"><h2>8-part Originality Report</h2><span class="count">Claim vs. Verdict</span></div>
          <div class="table-wrap">
            <table class="tbl parts">
              <tr><th>Part</th><th>Seller claim</th><th>Inspector verdict</th><th>Proof</th><th>Details</th></tr>
              <?php foreach ($detailCar["parts"] as $pt) { ?>
                <?php
                $claim = isset($pt["seller_claim"]) ? $pt["seller_claim"] : "Original";
                $verdict = isset($pt["inspector_verdict"]) && trim((string)$pt["inspector_verdict"]) !== "" ? $pt["inspector_verdict"] : "Not inspected";
                $proof = isset($pt["proof_level"]) ? $pt["proof_level"] : "No proof";
                $details = isset($pt["part_details"]) && trim((string)$pt["part_details"]) !== "" ? $pt["part_details"] : "-";
                ?>
                <tr>
                  <td class="part-name"><?php echo htmlspecialchars($pt["part_name"]); ?></td>
                  <td class="muted"><?php echo htmlspecialchars($claim); ?></td>
                  <td>
                    <b><?php echo htmlspecialchars($verdict); ?></b>
                    <?php if ($detailCar["verified"] && $verdict !== "Not inspected" && strtolower($verdict) !== strtolower($claim)) { ?>
                      <span class="flag flag-bad">Different from the seller’s claim</span>
                    <?php } ?>
                    <?php if ((strtolower($verdict) === "replaced" || strtolower($verdict) === "modified") && strtolower($proof) === "no proof") { ?>
                      <span class="flag flag-wait">Claimed, not proven</span>
                    <?php } ?>
                  </td>
                  <td class="muted small"><?php echo htmlspecialchars($proof); ?></td>
                  <td class="muted small"><?php echo htmlspecialchars($details); ?></td>
                </tr>
              <?php } ?>
            </table>
          </div>
        </section>

        <section class="panel">
          <div class="panel-head"><h2>Inspector notes</h2></div>
          <p><?php echo ($insp && trim((string)$insp["inspector_notes"]) !== "") ? htmlspecialchars($insp["inspector_notes"]) : "No additional inspector notes recorded."; ?></p>
        </section>
      </div>

      <aside class="side-cards">
        <section class="panel">
          <h2>Originality score</h2>
          <div class="score-num"><?php echo $score; ?>%</div>
          <div class="meter"><i style="width:<?php echo $score; ?>%"></i></div>
          <ul class="legend">
            <li><i class="dot d-original"></i>Original<b><?php echo (int)$orig["counts"]["Original"]; ?></b></li>
            <li><i class="dot d-replaced"></i>Replaced<b><?php echo (int)$orig["counts"]["Replaced"]; ?></b></li>
            <li><i class="dot d-modified"></i>Modified<b><?php echo (int)$orig["counts"]["Modified"]; ?></b></li>
            <li><i class="dot d-fake"></i>Not genuine<b><?php echo (int)$orig["counts"]["Not genuine"]; ?></b></li>
          </ul>
          <p class="rule">Original = 1 pt, Replaced = 0.5 pt, Modified &amp; Not genuine = 0 pt (out of 8 parts).</p>
        </section>

        <section class="panel">
          <h2>Vehicle checks</h2>
          <ul class="check-list">
            <li><span>VIN / Chassis</span><b><?php echo ($insp && $insp["vin_check"]) ? htmlspecialchars($insp["vin_check"]) : "Pending"; ?></b></li>
            <li><span>Engine number</span><b><?php echo ($insp && $insp["engine_no_check"]) ? htmlspecialchars($insp["engine_no_check"]) : "Pending"; ?></b></li>
            <li><span>Odometer</span><b><?php echo ($insp && (int)$insp["verified_odometer_km"] > 0) ? number_format((int)$insp["verified_odometer_km"]) . " km" : "Pending"; ?></b></li>
            <li><span>Paint check</span><b><?php echo ($insp && $insp["paint_check"]) ? htmlspecialchars($insp["paint_check"]) : "Pending"; ?></b></li>
            <li><span>Condition</span><b><?php echo ($insp && $insp["overall_condition"]) ? htmlspecialchars($insp["overall_condition"]) : "Pending"; ?></b></li>
          </ul>
        </section>
      </aside>
    </div>

  <?php } else { ?>
    <div class="grid">
      <section class="panel">
        <div class="panel-head"><h2>Request an inspection visit or test drive</h2></div>
        <form method="post" action="buyer.php?view=book">
          <div class="field">
            <label for="vCar">Select live car</label>
            <select id="vCar" name="car_id" required>
              <?php foreach ($cars as $c) { ?>
                <?php $sel = ((int)$data["selectedCarId"] === (int)$c["car_id"]) ? "selected" : ""; ?>
                <option value="<?php echo (int)$c["car_id"]; ?>" <?php echo $sel; ?>>
                  <?php echo htmlspecialchars($c["model_year"] . " " . $c["brand"] . " " . $c["model"] . " (BDT " . number_format((int)$c["price_bdt"]) . ")"); ?>
                </option>
              <?php } ?>
            </select>
          </div>
          <div class="field">
            <label for="vDate">Preferred date</label>
            <input type="date" id="vDate" name="visit_date" min="<?php echo date('Y-m-d'); ?>" required>
          </div>
          <div class="field">
            <label for="vTime">Preferred time</label>
            <select id="vTime" name="visit_time" required>
              <option value="">Choose a time slot</option>
              <option value="10:00 AM">10:00 AM</option>
              <option value="11:30 AM">11:30 AM</option>
              <option value="02:00 PM">02:00 PM</option>
              <option value="04:00 PM">04:00 PM</option>
              <option value="05:30 PM">05:30 PM</option>
            </select>
          </div>
          <div class="field">
            <label for="vType">Visit type</label>
            <select id="vType" name="visit_type">
              <option value="Inspection visit">Inspection visit</option>
              <option value="Test drive">Test drive</option>
            </select>
          </div>
          <div class="field">
            <label for="vNote">Note for seller (optional)</label>
            <textarea id="vNote" name="buyer_note" placeholder="Questions or meeting preference"></textarea>
          </div>
          <?php if ($data["error"] !== "") { ?>
            <p class="err"><?php echo htmlspecialchars($data["error"]); ?></p>
          <?php } ?>
          <button type="submit" name="book_visit" class="btn btn-green">Submit visit request</button>
        </form>
      </section>

      <section class="panel" style="flex:1.4">
        <div class="panel-head"><h2>Your visit requests</h2><span class="count"><?php echo count($visits); ?> requests</span></div>
        <div class="table-wrap">
          <table class="tbl">
            <tr><th>Car</th><th>Date &amp; Time</th><th>Type</th><th>Status</th><th>Seller contact</th></tr>
            <?php foreach ($visits as $v) { ?>
              <?php
              $vCarLabel = trim(($v["model_year"] ? $v["model_year"] . " " : "") . ($v["brand"] ? $v["brand"] . " " . $v["model"] : "Car #" . $v["car_id"]));
              $vPill = ($v["status"] === "Confirmed") ? "pill-good" : (($v["status"] === "Declined") ? "pill-bad" : (($v["status"] === "Completed") ? "pill-neutral" : "pill-wait"));
              ?>
              <tr>
                <td><b><?php echo htmlspecialchars($vCarLabel); ?></b></td>
                <td class="muted"><?php echo htmlspecialchars($v["visit_date"]); ?><br><span class="small"><?php echo htmlspecialchars($v["visit_time"]); ?></span></td>
                <td><?php echo htmlspecialchars($v["visit_type"]); ?></td>
                <td><span class="pill <?php echo $vPill; ?>"><?php echo htmlspecialchars($v["status"]); ?></span></td>
                <td>
                  <?php if ($v["status"] === "Confirmed" && !empty($v["seller_phone"])) { ?>
                    <b><?php echo htmlspecialchars($v["seller_name"]); ?></b><br>
                    <span class="small"><?php echo htmlspecialchars($v["seller_phone"]); ?></span>
                  <?php } else { ?>
                    <span class="muted small">Hidden until confirmed</span>
                  <?php } ?>
                </td>
              </tr>
            <?php } ?>
            <?php if (count($visits) === 0) { ?>
              <tr><td colspan="5" class="empty">No visit requests yet.</td></tr>
            <?php } ?>
          </table>
        </div>
      </section>
    </div>
  <?php } ?>
</main>

<div class="footer">
  <div class="wrap">TrueSpec. Every part. Every truth.</div>
</div>

<?php if ($view === "browse") { ?>
<script>
function filterBuyerCars() {
  var q = document.getElementById("bSearch").value.trim().toLowerCase();
  var brand = document.getElementById("bBrand").value;
  var verify = document.getElementById("bVerify").value;
  var style = document.getElementById("bStyle").value;
  var maxPrice = Number(document.getElementById("bMaxPrice").value) || 0;
  var minYear = Number(document.getElementById("bMinYear").value) || 0;
  var sortBy = document.getElementById("bSort").value;

  var tbody = document.querySelector("#browseTable tbody");
  var rows = Array.prototype.slice.call(tbody.querySelectorAll("tr[data-name]"));
  var visible = [];

  for (var i = 0; i < rows.length; i++) {
    var r = rows[i];
    var name = r.getAttribute("data-name") || "";
    var rBrand = r.getAttribute("data-brand") || "";
    var rVer = r.getAttribute("data-verified") || "0";
    var score = Number(r.getAttribute("data-score")) || 0;
    var price = Number(r.getAttribute("data-price")) || 0;
    var year = Number(r.getAttribute("data-year")) || 0;

    if (q !== "" && name.indexOf(q) === -1) { r.style.display = "none"; continue; }
    if (brand !== "" && rBrand !== brand) { r.style.display = "none"; continue; }
    if (verify === "verified" && rVer !== "1") { r.style.display = "none"; continue; }
    if (verify === "unverified" && rVer === "1") { r.style.display = "none"; continue; }
    if (style === "mostly-original" && score < 70) { r.style.display = "none"; continue; }
    if (style === "heavily-modified" && score >= 70) { r.style.display = "none"; continue; }
    if (maxPrice > 0 && price > maxPrice) { r.style.display = "none"; continue; }
    if (minYear > 0 && year < minYear) { r.style.display = "none"; continue; }

    r.style.display = "";
    visible.push({ el: r, score: score, price: price, year: year });
  }

  visible.sort(function(a, b) {
    if (sortBy === "price-asc") { return a.price - b.price; }
    if (sortBy === "price-desc") { return b.price - a.price; }
    if (sortBy === "year-desc") { return b.year - a.year; }
    return b.score - a.score;
  });

  for (var j = 0; j < visible.length; j++) {
    tbody.appendChild(visible[j].el);
  }

  document.getElementById("browseCount").textContent = visible.length + " cars";
}
</script>
<?php } ?>
</body>
</html>