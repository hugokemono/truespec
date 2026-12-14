<?php
require_once __DIR__ . "/../models/user_model.php";

function getSlideImageStyle($baseName) {
    $extensions = ["jpg", "jpeg", "png", "webp"];
    foreach ($extensions as $ext) {
        $path = "images/" . $baseName . "." . $ext;
        if (file_exists($path)) {
            return 'style="background-image: url(\'' . htmlspecialchars($path) . '\');"';
        }
    }
    return "";
}

function redirectByRole($role) {
    if ($role === "admin") {
        header("Location: admin.php");
        exit();
    } elseif ($role === "seller") {
        header("Location: seller.php");
        exit();
    } elseif ($role === "inspector") {
        header("Location: inspector.php");
        exit();
    } else {
        header("Location: buyer.php");
        exit();
    }
}

function handleAuth($conn) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_GET["action"]) && $_GET["action"] === "logout") {
        session_unset();
        session_destroy();
        header("Location: index.php");
        exit();
    }

    if (isset($_SESSION["user_id"]) && isset($_SESSION["role"])) {
        redirectByRole($_SESSION["role"]);
    }

    $data = [
        "tab" => (isset($_GET["tab"]) && $_GET["tab"] === "register") ? "register" : "login",
        "loginEmail" => "",
        "error" => "",
        "successMessage" => "",
        "pendingMessage" => "",
        "regRole" => "buyer",
        "regName" => "",
        "regEmail" => "",
        "regPhone" => "",
        "regCity" => "",
        "slide1Style" => getSlideImageStyle("slide1"),
        "slide2Style" => getSlideImageStyle("slide2"),
        "slide3Style" => getSlideImageStyle("slide3")
    ];

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $formType = isset($_POST["form_type"]) ? $_POST["form_type"] : "";

        if ($formType === "login") {
            $data["tab"] = "login";
            $data["loginEmail"] = trim($_POST["loginEmail"]);
            $password = $_POST["loginPassword"];

            if (empty($data["loginEmail"])) {
                $data["error"] = "Enter Email";
            } elseif (empty($password)) {
                $data["error"] = "Enter Password";
            } else {
                $user = findUserByEmail($conn, $data["loginEmail"]);
                if ($user && $user["password"] === $password) {
                    if ($user["role"] === "inspector" && $user["status"] === "pending") {
                        $data["error"] = "Your inspector account is pending admin approval.";
                    } elseif ($user["status"] === "pending") {
                        $data["error"] = "Account is pending admin approval.";
                    } elseif ($user["status"] === "suspended") {
                        $data["error"] = "Account is suspended.";
                    } else {
                        session_regenerate_id(true);
                        $_SESSION["user_id"] = $user["user_id"];
                        $_SESSION["full_name"] = $user["full_name"];
                        $_SESSION["role"] = $user["role"];
                        redirectByRole($user["role"]);
                    }
                } else {
                    $data["error"] = "Invalid Email or Password";
                }
            }
        }

        if ($formType === "register") {
            $data["tab"] = "register";
            $allowedRoles = ["buyer", "seller", "inspector"];
            $postedRole = isset($_POST["regRole"]) ? $_POST["regRole"] : "buyer";
            $data["regRole"] = in_array($postedRole, $allowedRoles, true) ? $postedRole : "buyer";
            $data["regName"] = trim($_POST["regName"]);
            $data["regEmail"] = trim($_POST["regEmail"]);
            $data["regPhone"] = trim($_POST["regPhone"]);
            $data["regCity"] = trim($_POST["regCity"]);
            $regPassword = $_POST["regPassword"];
            $regConfirm = $_POST["regConfirm"];
            $terms = isset($_POST["terms"]);

            if (empty($data["regName"]) || empty($data["regEmail"]) || empty($data["regPhone"]) || empty($data["regCity"]) || empty($regPassword)) {
                $data["error"] = "Fill all required fields";
            } elseif (strlen($regPassword) < 8) {
                $data["error"] = "Password must be at least 8 characters";
            } elseif ($regPassword !== $regConfirm) {
                $data["error"] = "Passwords do not match";
            } elseif (!$terms) {
                $data["error"] = "Accept Terms and Privacy Policy";
            } elseif (findUserByEmail($conn, $data["regEmail"]) !== null) {
                $data["error"] = "Email already exists";
            } else {
                $status = ($data["regRole"] === "inspector") ? "pending" : "active";
                $newId = createUserAccount(
                    $conn,
                    $data["regName"],
                    $data["regEmail"],
                    $regPassword,
                    $data["regPhone"],
                    $data["regCity"],
                    $data["regRole"],
                    $status
                );

                if ($newId > 0) {
                    if ($data["regRole"] === "inspector") {
                        createPendingInspector($conn, $newId, $data["regCity"]);
                        $data["pendingMessage"] = "Registration confirmed. Your inspector account for " . $data["regName"] . " is pending admin approval. Once approved by an admin, you can log in.";
                    } else {
                        $data["tab"] = "register";
                        $data["loginEmail"] = $data["regEmail"];
                        $data["successMessage"] = "Registration confirmed. You can now switch to Log in and sign in.";
                    }
                } else {
                    $data["error"] = "Registration failed";
                }
            }
        }
    }

    return $data;
}
?>