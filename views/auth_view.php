<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>TrueSpec | Log in or Create account</title>
  <link rel="stylesheet" href="css/auth.css?v=5">
</head>
<body>
<main class="stage">
  <section class="hero">
    <div class="slides">
      <div class="slide s1 active" <?php echo $data["slide1Style"]; ?>></div>
      <div class="slide s2" <?php echo $data["slide2Style"]; ?>></div>
      <div class="slide s3" <?php echo $data["slide3Style"]; ?>></div>
    </div>
    <div class="hero-shade"></div>
    <div class="hero-content">
      <a class="logo" href="index.php">
        <img class="brand-img" src="images/truespec-logo.png" alt="TrueSpec">
        <span class="logo-text"><b>TrueSpec</b><small>Every part. Every truth.</small></span>
      </a>
      <div class="hero-copy">
        <h1>Know exactly what is under the hood.</h1>
        <p>Every car on TrueSpec comes with an inspector-verified report, so you see what is original, replaced, modified or fake, with proof.</p>
      </div>
      <div class="legend">
        <div class="legend-item"><b>Original</b><span>Factory part, untouched</span></div>
        <div class="legend-item"><b>Replaced</b><span>Swapped for a like-for-like part</span></div>
        <div class="legend-item"><b>Modified</b><span>Changed from factory spec</span></div>
        <div class="legend-item"><b>Not genuine</b><span>Copy sold as the real thing</span></div>
      </div>
    </div>
  </section>

  <section class="auth">
    <div class="card">
      <header class="card-head">
        <?php if ($data["pendingMessage"] !== "") { ?>
          <h2>Registration confirmed</h2>
          <p class="card-sub">Your inspector account is waiting for admin approval.</p>
        <?php } elseif ($data["tab"] === "register") { ?>
          <h2>Join the garage</h2>
          <p class="card-sub">Create an account. Browsing is always free.</p>
        <?php } else { ?>
          <h2>Welcome back</h2>
          <p class="card-sub">Log in to see the truth behind every part.</p>
        <?php } ?>
      </header>

      <?php if ($data["pendingMessage"] !== "") { ?>
        <div class="pending">
          <div class="pending-icon">&#10003;</div>
          <h3>Pending admin approval</h3>
          <p><?php echo htmlspecialchars($data["pendingMessage"]); ?></p>
          <a href="index.php?tab=login" class="btn ghost">Back to log in</a>
        </div>
      <?php } else { ?>
        <div class="tabs">
          <a href="index.php?tab=login" class="tab <?php echo ($data["tab"] === "login") ? "active" : ""; ?>">Log in</a>
          <a href="index.php?tab=register" class="tab <?php echo ($data["tab"] === "register") ? "active" : ""; ?>">Create account</a>
        </div>

        <?php if ($data["tab"] !== "register") { ?>
          <form method="post">
            <input type="hidden" name="form_type" value="login">
            <?php if ($data["successMessage"] !== "") { ?>
              <p class="form-msg success"><?php echo htmlspecialchars($data["successMessage"]); ?></p>
            <?php } ?>
            <div class="field">
              <label>Email</label>
              <input type="email" name="loginEmail" placeholder="you@example.com" value="<?php echo htmlspecialchars($data["loginEmail"]); ?>">
            </div>
            <div class="field">
              <label>Password</label>
              <div class="pw-wrap">
                <input type="password" id="loginPassword" name="loginPassword" placeholder="Your password">
                <button type="button" class="pw-toggle" onclick="togglePw('loginPassword', this)">Show</button>
              </div>
            </div>
            <?php if ($data["error"] !== "") { ?><p class="form-msg error"><?php echo htmlspecialchars($data["error"]); ?></p><?php } ?>
            <button type="submit" class="btn">Log in</button>
          </form>
        <?php } else { ?>
          <form method="post">
            <input type="hidden" name="form_type" value="register">
            <fieldset class="roles three">
              <legend>I want to join as</legend>
              <label class="role-opt <?php echo ($data["regRole"] === "buyer") ? "selected" : ""; ?>">
                <input type="radio" name="regRole" value="buyer" <?php echo ($data["regRole"] === "buyer") ? "checked" : ""; ?> onchange="updateRoleHint('buyer')">
                <span>Buyer</span>
              </label>
              <label class="role-opt <?php echo ($data["regRole"] === "seller") ? "selected" : ""; ?>">
                <input type="radio" name="regRole" value="seller" <?php echo ($data["regRole"] === "seller") ? "checked" : ""; ?> onchange="updateRoleHint('seller')">
                <span>Seller</span>
              </label>
              <label class="role-opt <?php echo ($data["regRole"] === "inspector") ? "selected" : ""; ?>">
                <input type="radio" name="regRole" value="inspector" <?php echo ($data["regRole"] === "inspector") ? "checked" : ""; ?> onchange="updateRoleHint('inspector')">
                <span>Inspector</span>
              </label>
            </fieldset>
            <p class="role-hint" id="roleHint">
              <?php
              if ($data["regRole"] === "seller") {
                  echo "List your car with parts and proof, and request an inspection.";
              } elseif ($data["regRole"] === "inspector") {
                  echo "Apply as an inspector. An admin must approve your account before you can log in.";
              } else {
                  echo "Browse verified cars, check parts proof, and book visits.";
              }
              ?>
            </p>

            <div class="field">
              <label>Full name</label>
              <input type="text" name="regName" placeholder="Your full name" value="<?php echo htmlspecialchars($data["regName"]); ?>">
            </div>
            <div class="row">
              <div class="field">
                <label>Email</label>
                <input type="email" name="regEmail" placeholder="you@example.com" value="<?php echo htmlspecialchars($data["regEmail"]); ?>">
              </div>
              <div class="field">
                <label>Phone</label>
                <input type="tel" name="regPhone" placeholder="01XXXXXXXXX" value="<?php echo htmlspecialchars($data["regPhone"]); ?>">
              </div>
            </div>
            <div class="field">
              <label>City</label>
              <input type="text" name="regCity" placeholder="Dhaka" value="<?php echo htmlspecialchars($data["regCity"]); ?>">
            </div>
            <div class="field">
              <label>Password</label>
              <div class="pw-wrap">
                <input type="password" id="regPassword" name="regPassword" placeholder="At least 8 characters">
                <button type="button" class="pw-toggle" onclick="togglePw('regPassword', this)">Show</button>
              </div>
            </div>
            <div class="field">
              <label>Confirm password</label>
              <div class="pw-wrap">
                <input type="password" id="regConfirm" name="regConfirm" placeholder="Type it again">
                <button type="button" class="pw-toggle" onclick="togglePw('regConfirm', this)">Show</button>
              </div>
            </div>
            <label class="check">
              <input type="checkbox" name="terms" value="1">
              <span>I agree to the Terms and Privacy Policy</span>
            </label>
            <?php if ($data["error"] !== "") { ?><p class="form-msg error"><?php echo htmlspecialchars($data["error"]); ?></p><?php } ?>
            <button type="submit" class="btn">Create account</button>
          </form>
        <?php } ?>
      <?php } ?>
    </div>
    <p class="foot">&copy; TrueSpec. Verified parts. Honest cars.</p>
  </section>
</main>

<script>
(function () {
  var slides = document.querySelectorAll(".hero .slide");
  if (slides.length > 1) {
    var current = 0;
    setInterval(function () {
      slides[current].classList.remove("active");
      current = (current + 1) % slides.length;
      slides[current].classList.add("active");
    }, 7000);
  }
})();

function togglePw(inputId, btn) {
  var el = document.getElementById(inputId);
  if (!el) return;
  if (el.type === "password") {
    el.type = "text";
    btn.textContent = "Hide";
  } else {
    el.type = "password";
    btn.textContent = "Show";
  }
}

function updateRoleHint(role) {
  var hint = document.getElementById("roleHint");
  var labels = document.querySelectorAll(".roles label.role-opt");
  for (var i = 0; i < labels.length; i++) {
    var inp = labels[i].querySelector("input[type='radio']");
    if (inp && inp.value === role) {
      labels[i].classList.add("selected");
    } else {
      labels[i].classList.remove("selected");
    }
  }
  if (!hint) return;
  if (role === "seller") {
    hint.textContent = "List your car with parts and proof, and request an inspection.";
  } else if (role === "inspector") {
    hint.textContent = "Apply as an inspector. An admin must approve your account before you can log in.";
  } else {
    hint.textContent = "Browse verified cars, check parts proof, and book visits.";
  }
}
</script>
</body>
</html>