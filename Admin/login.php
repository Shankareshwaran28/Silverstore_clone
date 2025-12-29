<?php
session_start();

// Only 1 admin (no SQL)
$ADMIN_USERNAME = "admin";
$ADMIN_PASSWORD = "admin123";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    if ($username === $ADMIN_USERNAME && $password === $ADMIN_PASSWORD) {

        $_SESSION["admin_id"] = 1;
        $_SESSION["admin_name"] = "Admin";

        header("Location: Dashboard.php");
        exit;

    } else {
        $error = "Invalid Username or Password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>Admin Login</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex items-center justify-center h-screen">

<div class="bg-white w-96 p-6 rounded-xl shadow-xl">
    <h1 class="text-3xl font-bold text-center mb-4">Admin Login</h1>

    <?php if ($error): ?>
        <p class="text-red-600 text-center mb-3"><?= $error ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="username" placeholder="Username"
               class="w-full p-3 border rounded-lg mb-3" required>

        <input type="password" name="password" placeholder="Password"
               class="w-full p-3 border rounded-lg mb-3" required>

        <button class="w-full bg-purple-600 hover:bg-purple-700 text-white py-2 rounded-lg">
            Login
        </button>
    </form>
</div>

</body>
</html>
