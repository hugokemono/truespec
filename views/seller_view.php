<?php
$fullName = $data["fullName"];
$firstName = explode(" ", trim($fullName))[0];
$hour = (int)date("G");
$greeting = ($hour < 12) ? "Good morning" : (($hour < 18) ? "Good afternoon" : "Good evening");

$view = $data["view"];
$listings = $data["listings"];
$visits = $data["visits"];
$activeCount = (int)$data["activeCount"];
$verifiedCount = (int)$data["verifiedCount"];
$pendingVisitsCount = (int)$data["pendingVisitsCount"];
$editCar = $data["editCar"];

$partNames = ["Engine", "Exhaust", "Suspension", "Brakes", "Body and paint", "Wheels and tires", "Interior", "Electronics"];
$claimsList = ["Original", "Replaced", "Modified", "Not genuine"];
$proofsList = ["No proof", "Receipt", "Photo", "Receipt and photo"];

function getSellerCarTitle($car) {
    if (is_array($car) && !empty($car["car_title"])) {
        return (string)$car["car_title"];
    }
    $yr = isset($car["model_year"]) ? trim((string)$car["model_year"]) : "";
    $br = isset($car["brand"]) ? trim((string)$car["brand"]) : "";
    $md = isset($car["model"]) ? trim((string)$car["model"]) : "";
    $built = trim($yr . " " . $br . " " . $md);
    if ($built !== "") {
        return $built;
    }
    $cid = isset($car["car_id"]) ? (int)$car["car_id"] : 0;
    return "Car #" . $cid;
}

function sellerListingPill($status) {
    $norm = strtolower(trim((string)$status));
    if ($norm === "verified") { return '<span class="pill pill-good">Verified</span>'; }
    if ($norm === "inspection requested") { return '<span class="pill pill-wait">Inspection Requested</span>'; }
    if ($norm === "sold") { return '<span class="pill pill-neutral">Sold</span>'; }
    if ($norm === "draft") { return '<span class="pill pill-neutral">Draft</span>'; }
    return '<span class="pill pill-wait">Unverified</span>';
}

function sellerVisitPill($status) {
    if ($status === "Confirmed") { return '<span class="pill pill-good">Confirmed</span>'; }
    if ($status === "Declined") { return '<span class="pill pill-bad">Declined</span>'; }
    return '<span class="pill pill-wait">Pending</span>';
}

$showInspectionPopup = ($data["message"] !== "" && strpos($data["message"], "Inspection requested") !== false);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TrueSpec | Seller Home</title>
  <link rel="stylesheet" href="css/seller.css?v=8">
</head>
<body>

<header class="topbar">
  <div class="wrap topbar-inner">
    <a class="brand" href="seller.php?view=overview" aria-label="TrueSpec home">
      <img class="brand-img" src="images/truespec-logo.png" alt="TrueSpec">
    </a>

    <nav class="nav" aria-label="Main menu">
      <a href="seller.php?view=overview" class="<?php echo ($view === 'overview') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z"/></svg>
        <span>Home</span>
      </a>
      <a href="seller.php?view=listings" class="<?php echo ($view === 'listings') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 13l2-6h14l2 6v5H3z M3 13h18 M7 18v2 M17 18v2"/></svg>
        <span>My listings</span>
        <?php if (count($listings) > 0) { ?><em class="badge"><?php echo count($listings); ?></em><?php } ?>
      </a>
      <a href="seller.php?view=addcar" class="<?php echo ($view === 'addcar' || $view === 'editcar') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14 M5 12h14"/></svg>
        <span>Add a car</span>
      </a>
      <a href="seller.php?view=inspections" class="<?php echo ($view === 'inspections') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4h6v3H9z M6 5h12v16H6z M9 13l2 2 4-4"/></svg>
        <span>Inspections</span>
      </a>
      <a href="seller.php?view=visits" class="<?php echo ($view === 'visits') ? 'current' : ''; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v14H4z M4 10h16 M8 3v4 M16 3v4"/></svg>
        <span>Visits</span>
        <?php if ($pendingVisitsCount > 0) { ?><em class="badge"><?php echo $pendingVisitsCount; ?></em><?php } ?>
      </a>
    </nav>

    <div class="user">
      <div class="avatar"><?php echo strtoupper(substr($fullName, 0, 1)); ?></div>
      <div class="who">
        <span class="user-name"><?php echo htmlspecialchars($fullName); ?></span>
        <span class="role-badge">Seller</span>
      </div>
      <a href="index.php?action=logout" class="btn-small">Log out</a>
    </div>
  </div>
</header>

<?php if ($view === "overview") { ?>
  <?php $topCar = !empty($listings) ? $listings[0] : null; ?>
  <?php $topCarTitle = ($topCar !== null) ? getSellerCarTitle($topCar) : ""; ?>
  <section class="hero">
    <div class="wrap hero-row">
      <div class="hero-main">
        <p class="hero-tag">Seller home</p>
        <h1><?php echo htmlspecialchars($greeting . ", " . $firstName); ?></h1>
        <p class="hero-text">You have <?php echo $activeCount; ?> active listings and <?php echo $pendingVisitsCount; ?> pending visit requests. List honest parts, request inspections, and handle buyer visits.</p>
        <div class="quick">
          <span>Jump to:</span>
          <button type="button" onclick="window.location.href='seller.php?view=addcar'">Add a car</button>
          <button type="button" onclick="window.location.href='seller.php?view=inspections'">Inspections</button>
          <button type="button" onclick="window.location.href='seller.php?view=visits'">Visit requests</button>
        </div>
      </div>

      <?php if ($topCar !== null) { ?>
        <div class="next-card">
          <p class="label-sm">Top listing</p>
          <h3><?php echo htmlspecialchars($topCarTitle); ?></h3>
          <p>
            BDT <?php echo number_format((int)$topCar["price_bdt"]); ?> &middot; <?php echo htmlspecialchars($topCar["listing_status"]); ?><br>
            <?php echo htmlspecialchars($topCar["location"]); ?>
          </p>
          <a href="seller.php?view=listings" class="btn btn-green">Manage listings</a>
        </div>
      <?php } ?>
    </div>
  </section>
<?php } elseif ($view === "listings") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Seller</p>
      <h1>My listings</h1>
      <p class="hero-text">Manage your cars, publish drafts, request inspections, or mark cars as sold.</p>
    </div>
  </section>
<?php } elseif ($view === "addcar") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Seller</p>
      <h1>Add a car</h1>
      <p class="hero-text">Enter car specs, photos, and the 8-part originality checklist with proof.</p>
    </div>
  </section>
<?php } elseif ($view === "editcar" && $editCar !== null) { ?>
  <?php $editTitle = getSellerCarTitle($editCar); ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Seller</p>
      <h1>Edit listing</h1>
      <p class="hero-text">Update details or parts for <?php echo htmlspecialchars($editTitle); ?>.</p>
    </div>
  </section>
<?php } elseif ($view === "inspections") { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Seller</p>
      <h1>Inspection requests</h1>
      <p class="hero-text">Request an inspection and track its stage from submission to verification.</p>
    </div>
  </section>
<?php } else { ?>
  <section class="hero compact">
    <div class="wrap">
      <p class="hero-tag">Seller</p>
      <h1>Visit requests</h1>
      <p class="hero-text">Confirm or decline buyer visit and test-drive requests.</p>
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
        <div class="stat-icon c0"><svg viewBox="0 0 24 24"><path d="M3 13l2-6h14l2 6v5H3z M3 13h18 M7 18v2 M17 18v2"/></svg></div>
        <b><?php echo $activeCount; ?></b>
        <span>Active listings</span>
      </div>
      <div class="stat">
        <div class="stat-icon c1"><svg viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg></div>
        <b><?php echo $verifiedCount; ?></b>
        <span>Verified cars</span>
      </div>
      <div class="stat">
        <div class="stat-icon c2"><svg viewBox="0 0 24 24"><path d="M4 6h16v14H4z M4 10h16 M8 3v4 M16 3v4"/></svg></div>
        <b><?php echo $pendingVisitsCount; ?></b>
        <span>Pending visits</span>
      </div>
      <div class="stat">
        <div class="stat-icon c3"><svg viewBox="0 0 24 24"><path d="M9 4h6v3H9z M6 5h12v16H6z M9 13l2 2 4-4"/></svg></div>
        <b><?php echo count($listings); ?></b>
        <span>Total cars added</span>
      </div>
    </div>

    <div class="grid">
      <section class="panel">
        <div class="panel-head">
          <h2>My cars</h2>
          <?php $shown = min(4, count($listings)); ?>
          <span class="count"><?php echo $shown; ?> shown</span>
        </div>
        <div class="table-wrap">
          <table class="tbl">
            <tr><th>Picture</th><th>Car</th><th>Price</th><th>Status</th><th></th></tr>
            <?php
            $cnt = 0;
            foreach ($listings as $c) {
                if ($cnt === 4) { break; }
                $cnt++;
                $carTitle = getSellerCarTitle($c);
                $locText = isset($c["location"]) ? $c["location"] : "";
                $priceNum = isset($c["price_bdt"]) ? (int)$c["price_bdt"] : 0;
            ?>
              <tr>
                <td><?php echo renderCarPhoto($conn, $c["car_id"], $carTitle, "listing"); ?></td>
                <td>
                  <div class="item"><?php echo htmlspecialchars($carTitle); ?></div>
                  <span class="muted small"><?php echo htmlspecialchars($locText); ?></span>
                </td>
                <td><b>BDT <?php echo number_format($priceNum); ?></b></td>
                <td><?php echo sellerListingPill($c["listing_status"]); ?></td>
                <td><a href="seller.php?view=editcar&amp;car_id=<?php echo (int)$c["car_id"]; ?>" class="btn row-btn">Edit</a></td>
              </tr>
            <?php } ?>
            <?php if (count($listings) === 0) { ?>
              <tr><td colspan="5" class="empty">No cars added yet.</td></tr>
            <?php } ?>
          </table>
        </div>
        <a href="seller.php?view=listings" class="btn btn-line btn-wide">View all listings</a>
      </section>

      <aside class="side-cards">
        <section class="panel">
          <h2>Visits needing reply</h2>
          <ul style="list-style:none">
            <?php
            $hasPending = false;
            foreach ($visits as $v) {
                if ($v["status"] !== "Pending") { continue; }
                $hasPending = true;
            ?>
              <li class="visit-item">
                <div>
                  <b><?php echo htmlspecialchars($v["car_name"]); ?></b><br>
                  <span class="muted small"><?php echo htmlspecialchars($v["buyer_name"] . " · " . $v["visit_date"] . " (" . $v["visit_time"] . ")"); ?></span>
                </div>
                <div>
                  <form method="post" action="seller.php?view=overview" style="display:inline">
                    <input type="hidden" name="decide_visit_id" value="<?php echo (int)$v["visit_id"]; ?>">
                    <input type="hidden" name="visit_decision" value="Confirmed">
                    <input type="hidden" name="return_view" value="overview">
                    <button type="submit" class="btn btn-green row-btn">Accept</button>
                  </form>
                  <form method="post" action="seller.php?view=overview" style="display:inline">
                    <input type="hidden" name="decide_visit_id" value="<?php echo (int)$v["visit_id"]; ?>">
                    <input type="hidden" name="visit_decision" value="Declined">
                    <input type="hidden" name="return_view" value="overview">
                    <button type="submit" class="btn btn-line row-btn">Decline</button>
                  </form>
                </div>
              </li>
            <?php } ?>
            <?php if (!$hasPending) { ?>
              <li class="empty">No pending visit requests.</li>
            <?php } ?>
          </ul>
        </section>

        <section class="panel">
          <h2>Checklist rules</h2>
          <ul class="legend">
            <li><i class="dot d-original"></i>Original (factory part)</li>
            <li><i class="dot d-replaced"></i>Replaced (like-for-like swap)</li>
            <li><i class="dot d-modified"></i>Modified (changed from stock)</li>
            <li><i class="dot d-fake"></i>Not genuine (copy / fake)</li>
          </ul>
          <p class="small muted">Editing a Verified car removes its badge until re-inspected.</p>
        </section>
      </aside>
    </div>

  <?php } elseif ($view === "listings") { ?>
    <section class="panel">
      <div class="panel-head">
        <h2>My listings</h2>
        <a href="seller.php?view=addcar" class="btn btn-green row-btn">+ Add a car</a>
      </div>

      <div class="toolbar">
        <input type="text" id="lSearch" placeholder="Search by brand, model, or city" aria-label="Search listings" oninput="filterSellerListings()">
        <select id="lStatus" aria-label="Filter by status" onchange="filterSellerListings()">
          <option value="">All statuses</option>
          <option value="Draft">Draft</option>
          <option value="Unverified">Unverified</option>
          <option value="Inspection Requested">Inspection Requested</option>
          <option value="Verified">Verified</option>
          <option value="Sold">Sold</option>
        </select>
      </div>

      <div class="table-wrap">
        <table class="tbl" id="sellerListingsTable">
          <thead>
            <tr><th>Picture</th><th>Car</th><th>Specs &amp; Price</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($listings as $c) { ?>
              <?php
              $carTitle = getSellerCarTitle($c);
              $st = isset($c["listing_status"]) ? trim((string)$c["listing_status"]) : "Unverified";
              $brandStr = isset($c["brand"]) ? $c["brand"] : "";
              $modelStr = isset($c["model"]) ? $c["model"] : "";
              $locStr = isset($c["location"]) ? $c["location"] : "";
              $priceNum = isset($c["price_bdt"]) ? (int)$c["price_bdt"] : 0;
              $mileageNum = isset($c["mileage_km"]) ? (int)$c["mileage_km"] : 0;
              $hay = strtolower($brandStr . " " . $modelStr . " " . $locStr);
              ?>
              <tr data-search="<?php echo htmlspecialchars($hay); ?>" data-status="<?php echo htmlspecialchars(strtolower($st)); ?>">
                <td><?php echo renderCarPhoto($conn, $c["car_id"], $carTitle, "listing"); ?></td>
                <td>
                  <div class="item"><?php echo htmlspecialchars($carTitle); ?></div>
                  <span class="muted small"><?php echo htmlspecialchars($locStr); ?></span>
                </td>
                <td>
                  <b>BDT <?php echo number_format($priceNum); ?></b><br>
                  <span class="muted small"><?php echo number_format($mileageNum); ?> km</span>
                </td>
                <td><?php echo sellerListingPill($st); ?></td>
                <td>
                  <a href="seller.php?view=editcar&amp;car_id=<?php echo (int)$c["car_id"]; ?>" class="btn row-btn">Edit</a>
                  <?php if (strtolower($st) === "draft") { ?>
                    <form method="post" action="seller.php?view=listings" style="display:inline">
                      <input type="hidden" name="publish_draft_id" value="<?php echo (int)$c["car_id"]; ?>">
                      <button type="submit" class="btn btn-line row-btn">Publish live</button>
                    </form>
                  <?php } ?>
                  <?php if (strtolower($st) === "unverified" || strtolower($st) === "draft") { ?>
                    <form method="post" action="seller.php?view=listings" style="display:inline">
                      <input type="hidden" name="request_inspection_id" value="<?php echo (int)$c["car_id"]; ?>">
                      <input type="hidden" name="return_view" value="listings">
                      <button type="submit" class="btn btn-green row-btn">Request inspection</button>
                    </form>
                  <?php } ?>
                  <?php if (strtolower($st) !== "sold") { ?>
                    <form method="post" action="seller.php?view=listings" style="display:inline">
                      <input type="hidden" name="mark_sold_id" value="<?php echo (int)$c["car_id"]; ?>">
                      <button type="submit" class="btn btn-line row-btn">Mark sold</button>
                    </form>
                  <?php } ?>
                </td>
              </tr>
            <?php } ?>
            <?php if (count($listings) === 0) { ?>
              <tr><td colspan="5" class="empty">No cars added yet.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </section>

  <?php } elseif ($view === "addcar" || $view === "editcar") { ?>
    <?php
    $isEdit = ($view === "editcar" && $editCar !== null);
    $brandVal = $isEdit && isset($editCar["brand"]) ? $editCar["brand"] : (isset($_POST["brand"]) ? (string)$_POST["brand"] : "");
    $modelVal = $isEdit && isset($editCar["model"]) ? $editCar["model"] : (isset($_POST["model"]) ? (string)$_POST["model"] : "");
    $yearVal = $isEdit && isset($editCar["model_year"]) ? (int)$editCar["model_year"] : (isset($_POST["model_year"]) ? (int)$_POST["model_year"] : "");
    $mileageVal = $isEdit && isset($editCar["mileage_km"]) ? (int)$editCar["mileage_km"] : (isset($_POST["mileage_km"]) ? (int)$_POST["mileage_km"] : "");
    $priceVal = $isEdit && isset($editCar["price_bdt"]) ? (int)$editCar["price_bdt"] : (isset($_POST["price_bdt"]) ? (int)$_POST["price_bdt"] : "");
    $locVal = $isEdit && isset($editCar["location"]) ? $editCar["location"] : (isset($_POST["location"]) ? (string)$_POST["location"] : "");

    $postedDetails = isset($_POST["details"]) && is_array($_POST["details"]) ? $_POST["details"] : [];
    ?>

    <a href="seller.php?view=listings" class="back">&larr; Back to my listings</a>

    <?php if ($isEdit && isset($editCar["listing_status"]) && strtolower(trim((string)$editCar["listing_status"])) === "verified") { ?>
      <p class="warn-box">This car is currently Verified. Saving changes will remove the Verified badge until re-inspected.</p>
    <?php } ?>

    <section class="panel">
      <div class="panel-head"><h2><?php echo $isEdit ? "Edit car &amp; checklist" : "Add a car"; ?></h2></div>

      <form method="post" action="seller.php?view=<?php echo $isEdit ? 'editcar&amp;car_id=' . $carIdHidden : 'addcar'; ?>" enctype="multipart/form-data">
        <input type="hidden" name="edit_car_id" value="<?php echo $carIdHidden; ?>">

        <div class="two">
          <div class="field">
            <label for="cBrand">Brand</label>
            <input type="text" id="cBrand" name="brand" value="<?php echo htmlspecialchars($brandVal); ?>" placeholder="e.g. Toyota" required>
          </div>
          <div class="field">
            <label for="cModel">Model</label>
            <input type="text" id="cModel" name="model" value="<?php echo htmlspecialchars($modelVal); ?>" placeholder="e.g. Supra RZ" required>
          </div>
        </div>

        <div class="two">
          <div class="field">
            <label for="cYear">Year</label>
            <input type="number" id="cYear" name="model_year" min="1950" max="2030" value="<?php echo $yearVal; ?>" required>
          </div>
          <div class="field">
            <label for="cMileage">Mileage (km)</label>
            <input type="number" id="cMileage" name="mileage_km" min="0" value="<?php echo $mileageVal; ?>" required>
          </div>
        </div>

        <div class="two">
          <div class="field">
            <label for="cPrice">Price (BDT)</label>
            <input type="number" id="cPrice" name="price_bdt" min="0" value="<?php echo $priceVal; ?>" required>
          </div>
          <div class="field">
            <label for="cLoc">Location</label>
            <input type="text" id="cLoc" name="location" value="<?php echo htmlspecialchars($locVal); ?>" placeholder="e.g. Dhanmondi, Dhaka" required>
          </div>
        </div>

        <div class="field">
          <label for="cPhotos">Photos / receipts</label>
          <input type="file" id="cPhotos" name="photos[]" accept="image/*" multiple>
          <?php if ($isEdit && !empty($editCar["photos"])) { ?>
            <div class="photo-preview-row">
              <?php foreach ($editCar["photos"] as $ph) { ?>
                <?php if (!empty($ph["exists"]) && !empty($ph["path"])) { ?>
                  <img src="<?php echo htmlspecialchars($ph["path"]); ?>" alt="Car photo">
                <?php } ?>
              <?php } ?>
            </div>
            <ul class="files">
              <?php foreach ($editCar["photos"] as $ph) { ?>
                <li><?php echo htmlspecialchars($ph["file_url"]); ?></li>
              <?php } ?>
            </ul>
          <?php } ?>
        </div>

        <div class="panel-head" style="margin-top:16px"><h2>8-part originality checklist</h2><span class="count">8 parts</span></div>
        <div class="table-wrap">
          <table class="tbl parts">
            <tr><th>Part</th><th>Your claim</th><th>Proof</th><th>Details</th></tr>
            <?php foreach ($partNames as $idx => $pName) { ?>
              <?php
              $pRow = isset($partsMap[$pName]) ? $partsMap[$pName] : [];
              $clVal = isset($pRow["seller_claim"])
                  ? $pRow["seller_claim"]
                  : (isset($_POST["claim"][$idx]) ? (string)$_POST["claim"][$idx] : "");
              $prVal = isset($pRow["proof_level"])
                  ? $pRow["proof_level"]
                  : (isset($_POST["proof"][$idx]) ? (string)$_POST["proof"][$idx] : "");
              $dtVal = isset($pRow["part_details"])
                  ? $pRow["part_details"]
                  : (isset($postedDetails[$idx]) ? (string)$postedDetails[$idx] : "");
              $showFlag = (($clVal === "Replaced" || $clVal === "Modified") && $prVal === "No proof");
              ?>
              <tr>
                <td class="part-name"><?php echo htmlspecialchars($pName); ?></td>
                <td>
                  <select name="claim[<?php echo $idx; ?>]" id="sClaim_<?php echo $idx; ?>" onchange="refreshSellerPartFlag(<?php echo $idx; ?>)">
                    <?php if ($clVal === "") { ?><option value="" selected>Select claim</option><?php } ?>
                    <?php foreach ($claimsList as $co) { ?>
                      <option value="<?php echo $co; ?>" <?php echo ($clVal === $co) ? "selected" : ""; ?>><?php echo $co; ?></option>
                    <?php } ?>
                  </select>
                </td>
                <td>
                  <select name="proof[<?php echo $idx; ?>]" id="sProof_<?php echo $idx; ?>" onchange="refreshSellerPartFlag(<?php echo $idx; ?>)">
                    <?php if ($prVal === "") { ?><option value="" selected>Select proof</option><?php } ?>
                    <?php foreach ($proofsList as $po) { ?>
                      <option value="<?php echo $po; ?>" <?php echo ($prVal === $po) ? "selected" : ""; ?>><?php echo $po; ?></option>
                    <?php } ?>
                  </select>
                  <span id="sFlag_<?php echo $idx; ?>"><?php if ($showFlag) { ?><span class="flag">Claimed, not proven</span><?php } ?></span>
                </td>
                <td>
                  <input type="text" name="details[<?php echo $idx; ?>]" value="<?php echo htmlspecialchars($dtVal); ?>" placeholder="Brand, change note">
                </td>
              </tr>
            <?php } ?>
          </table>
        </div>

        <?php if ($data["error"] !== "") { ?>
          <p class="err"><?php echo htmlspecialchars($data["error"]); ?></p>
        <?php } ?>

        <div style="margin-top:12px">
          <button type="submit" name="save_car_listing" value="1" class="btn btn-green">Save live listing</button>
          <button type="submit" name="save_car_listing" value="1" onclick="document.getElementById('saveAsDraftInput').value='1';" class="btn btn-line">Save as draft</button>
          <input type="hidden" name="save_as_draft" id="saveAsDraftInput" value="0">
        </div>
      </form>
    </section>

  <?php } elseif ($view === "inspections") { ?>
    <section class="panel">
      <div class="panel-head"><h2>Inspection progress</h2><span class="count"><?php echo count($listings); ?> cars</span></div>
      <div class="table-wrap">
        <table class="tbl">
          <tr><th>Picture</th><th>Car</th><th>Listing status</th><th>Inspection stage</th><th>Action</th></tr>
          <?php foreach ($listings as $c) { ?>
            <?php
            $carTitle = getSellerCarTitle($c);
            $locStr = isset($c["location"]) ? $c["location"] : "";
            $stStr = isset($c["listing_status"]) ? trim((string)$c["listing_status"]) : "Unverified";
            $stageStr = isset($c["inspection_stage"]) ? $c["inspection_stage"] : "Not requested";
            $canReq = (strtolower($stStr) === "unverified" || strtolower($stStr) === "draft");
            ?>
            <tr>
              <td><?php echo renderCarPhoto($conn, $c["car_id"], $carTitle, "listing"); ?></td>
              <td>
                <b><?php echo htmlspecialchars($carTitle); ?></b><br>
                <span class="muted small"><?php echo htmlspecialchars($locStr); ?></span>
              </td>
              <td><?php echo sellerListingPill($stStr); ?></td>
              <td><b><?php echo htmlspecialchars($stageStr); ?></b></td>
              <td>
                <?php if ($canReq) { ?>
                  <form method="post" action="seller.php?view=inspections" style="display:inline">
                    <input type="hidden" name="request_inspection_id" value="<?php echo (int)$c["car_id"]; ?>">
                    <input type="hidden" name="return_view" value="inspections">
                    <button type="submit" class="btn btn-green row-btn">Request inspection</button>
                  </form>
                <?php } else { ?>
                  <span class="muted small"><?php echo htmlspecialchars($stageStr); ?></span>
                <?php } ?>
              </td>
            </tr>
          <?php } ?>
          <?php if (count($listings) === 0) { ?>
            <tr><td colspan="5" class="empty">No cars in inspection queue.</td></tr>
          <?php } ?>
        </table>
      </div>
    </section>

  <?php } else { ?>
    <section class="panel">
      <div class="panel-head"><h2>Buyer visit requests</h2><span class="count"><?php echo count($visits); ?> total</span></div>
      <div class="table-wrap">
        <table class="tbl">
          <tr><th>Car</th><th>Buyer</th><th>Date &amp; Time</th><th>Type</th><th>Status</th><th>Decision</th></tr>
          <?php foreach ($visits as $v) { ?>
            <tr>
              <td><b><?php echo htmlspecialchars($v["car_name"]); ?></b></td>
              <td><?php echo htmlspecialchars($v["buyer_name"]); ?></td>
              <td class="muted"><?php echo htmlspecialchars($v["visit_date"]); ?><br><span class="small"><?php echo htmlspecialchars($v["visit_time"]); ?></span></td>
              <td><?php echo htmlspecialchars($v["visit_type"]); ?></td>
              <td><?php echo sellerVisitPill($v["status"]); ?></td>
              <td>
                <?php if ($v["status"] === "Pending") { ?>
                  <form method="post" action="seller.php?view=visits" style="display:inline">
                    <input type="hidden" name="decide_visit_id" value="<?php echo (int)$v["visit_id"]; ?>">
                    <input type="hidden" name="visit_decision" value="Confirmed">
                    <input type="hidden" name="return_view" value="visits">
                    <button type="submit" class="btn btn-green row-btn">Accept</button>
                  </form>
                  <form method="post" action="seller.php?view=visits" style="display:inline">
                    <input type="hidden" name="decide_visit_id" value="<?php echo (int)$v["visit_id"]; ?>">
                    <input type="hidden" name="visit_decision" value="Declined">
                    <input type="hidden" name="return_view" value="visits">
                    <button type="submit" class="btn btn-line row-btn">Decline</button>
                  </form>
                <?php } else { ?>
                  <span class="muted small">Updated</span>
                <?php } ?>
              </td>
            </tr>
          <?php } ?>
          <?php if (count($visits) === 0) { ?>
            <tr><td colspan="6" class="empty">No visit requests yet.</td></tr>
          <?php } ?>
        </table>
      </div>
    </section>
  <?php } ?>
</main>

<div class="footer">
  <div class="wrap">TrueSpec. Every part. Every truth.</div>
</div>

<?php if ($showInspectionPopup) { ?>
<script>
alert("Inspection request was submitted successfully.");
</script>
<?php } ?>

<?php if ($view === "listings") { ?>
<script>
function filterSellerListings() {
  var q = document.getElementById("lSearch").value.trim().toLowerCase();
  var st = document.getElementById("lStatus").value.trim().toLowerCase();
  var rows = document.querySelectorAll("#sellerListingsTable tbody tr[data-search]");
  for (var i = 0; i < rows.length; i++) {
    var r = rows[i];
    var hay = (r.getAttribute("data-search") || "").trim().toLowerCase();
    var rSt = (r.getAttribute("data-status") || "").trim().toLowerCase();
    if (st !== "" && rSt !== st) { r.style.display = "none"; continue; }
    if (q !== "" && hay.indexOf(q) === -1) { r.style.display = "none"; continue; }
    r.style.display = "";
  }
}
</script>
<?php } ?>

<?php if ($view === "addcar" || $view === "editcar") { ?>
<script>
function refreshSellerPartFlag(idx) {
  var clEl = document.getElementById("sClaim_" + idx);
  var prEl = document.getElementById("sProof_" + idx);
  var flEl = document.getElementById("sFlag_" + idx);
  if (!clEl || !prEl || !flEl) { return; }
  var cl = clEl.value;
  var pr = prEl.value;
  if ((cl === "Replaced" || cl === "Modified") && pr === "No proof") {
    flEl.innerHTML = '<span class="flag">Claimed, not proven</span>';
  } else {
    flEl.innerHTML = "";
  }
}
</script>
<?php } ?>
</body>
</html>