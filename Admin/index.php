<?php
session_start();
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION["admin_name"];

// Database connection
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "silverstore";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// ===== Fetch recent orders =====
$sql = "SELECT o.id AS order_id, u.full_name AS customer_name, o.total, o.status
        FROM orders o
        LEFT JOIN users u ON o.customer_id = u.id
        ORDER BY o.id DESC
        LIMIT 10";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-100">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Admin Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
<style>
.sidebar-active { @apply bg-gradient-to-r from-purple-600 to-pink-600 text-white; }
.glass { backdrop-filter: blur(12px); background: rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.2);}
.hover-scale { transition: all 0.3s ease; }
.hover-scale:hover { transform: translateY(-8px); box-shadow:0 20px 25px -5px rgba(0,0,0,0.1);}
</style>
</head>
<body class="h-full flex font-sans">

<!-- Sidebar -->
<aside class="w-64 h-screen fixed bg-gradient-to-b from-gray-900 to-black text-gray-100 flex flex-col shadow-2xl">
  <div class="p-6 border-b border-gray-800">
    <h1 class="text-2xl font-bold bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">SilverStore</h1>
  </div>
  <nav class="flex-1 px-4 py-6 space-y-2">
    <a href="index.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl sidebar-active hover:shadow-lg hover:shadow-purple-500/20">
      <i class="fas fa-tachometer-alt text-lg"></i><span class="font-medium">Dashboard</span>
    </a>
  </nav>
  <div class="p-4 border-t border-gray-800">
    <a href="logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-red-900/50 text-red-400 transition">
      <i class="fas fa-sign-out-alt"></i><span class="font-medium">Sign Out</span>
    </a>
  </div>
</aside>

<!-- Main Content -->
<div class="flex-1 ml-64">

<header class="bg-white shadow-lg border-b border-gray-200">
  <div class="px-8 py-4 flex justify-between items-center">
    <h2 class="text-3xl font-bold text-gray-800">Dashboard Overview</h2>
    <div class="flex items-center space-x-4">
      <div class="text-right">
        <p class="text-sm text-gray-500">Welcome back,</p>
        <p class="font-semibold text-gray-800"><?= $adminName ?></p>
      </div>
      <div class="w-12 h-12 rounded-full bg-gradient-to-r from-purple-500 to-pink-500 flex items-center justify-center text-white font-bold text-xl">A</div>
    </div>
  </div>
</header>

<!-- Recent Orders -->
<div class="px-8 py-8">
  <div class="bg-white rounded-2xl shadow-xl p-6">
    <h3 class="text-2xl font-bold text-gray-800 mb-4">Recent Orders</h3>
    <div class="overflow-x-auto">
      <table class="w-full text-left">
        <thead>
          <tr class="border-b border-gray-200">
            <th class="py-3 px-4 text-gray-600 font-semibold">Order ID</th>
            <th class="py-3 px-4 text-gray-600 font-semibold">Customer</th>
            <th class="py-3 px-4 text-gray-600 font-semibold">Amount</th>
            <th class="py-3 px-4 text-gray-600 font-semibold">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
              <tr class="hover:bg-gray-50 transition">
                <td class="py-3 px-4"><?= $row['order_id'] ?></td>
                <td class="py-3 px-4"><?= $row['customer_name'] ?? 'Guest' ?></td>
                <td class="py-3 px-4">$<?= number_format($row['total'], 2) ?></td>
                <td class="py-3 px-4">
                  <span class="<?= $row['status'] == 'completed' ? 'text-green-600' : ($row['status']=='pending' ? 'text-yellow-600' : 'text-red-600') ?>">
                    <?= ucfirst($row['status']) ?>
                  </span>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="4" class="py-3 px-4 text-center text-gray-500">No orders found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</div>
</body>
</html>
