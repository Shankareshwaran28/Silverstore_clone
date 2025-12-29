<?php
session_start();
require_once "config.php";

// Fetch all customers (non-admin users)
$customers = [];

$query = "
    SELECT customer_id, username, email, created_at 
    FROM users 
    WHERE is_admin = 0
    ORDER BY id DESC
";

$result = mysqli_query($conn, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $customers[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-100">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Customer List</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
  <style>
    .sidebar-active { @apply bg-gradient-to-r from-purple-600 to-pink-600 text-white; }
    .glass { backdrop-filter: blur(12px); background: rgba(255, 255, 255, 0.15); border: 1px solid rgba(255, 255, 255, 0.2); }
    .hover-scale { transition: all 0.3s ease; }
    .hover-scale:hover { transform: translateY(-8px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
  </style>
</head>

<body class="h-full flex font-sans">

  <!-- Sidebar -->
  <aside class="w-64 h-screen fixed bg-gradient-to-b from-gray-900 to-black text-gray-100 flex flex-col shadow-2xl">
    <div class="p-6 border-b border-gray-800">
      <h1 class="text-2xl font-bold bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">
        SilverStore
      </h1>
    </div>

    <nav class="flex-1 px-4 py-6 space-y-2">
      <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-tachometer-alt text-lg"></i>
        <span class="font-medium">Dashboard</span>
      </a>

      <a href="categories.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-th-large"></i>
        <span>Categories</span>
      </a>

      <a href="subcategories.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-list-ul"></i>
        <span>Subcategories</span>
      </a>

      <a href="products.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-box-open"></i>
        <span>Products</span>
      </a>

      <a href="orders.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-shopping-cart"></i>
        <span>Orders</span>
      </a>

      <!-- Active -->
      <a href="customers.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl sidebar-active shadow-lg shadow-purple-500/20">
        <i class="fas fa-users text-lg"></i>
        <span class="font-medium">Customers</span>
      </a>
    </nav>

    <div class="p-4 border-t border-gray-800">
      <a href="logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-red-900/50 text-red-400 transition">
        <i class="fas fa-sign-out-alt"></i>
        <span class="font-medium">Sign Out</span>
      </a>
    </div>
  </aside>

  <!-- Main Content -->
  <div class="flex-1 ml-64">

    <!-- Top Bar -->
    <header class="bg-white shadow-lg border-b border-gray-200">
      <div class="px-8 py-4 flex justify-between items-center">
        <h2 class="text-3xl font-bold text-gray-800">Customer List</h2>

        <div class="flex items-center space-x-4">
          <div class="text-right">
            <p class="text-sm text-gray-500">Welcome back,</p>
            <p class="font-semibold text-gray-800">Admin User</p>
          </div>
          <div class="w-12 h-12 rounded-full bg-gradient-to-r from-purple-500 to-pink-500 flex items-center justify-center text-white font-bold text-xl">
            A
          </div>
        </div>
      </div>
    </header>

    <!-- Customer Table -->
    <div class="px-8 py-8">
      <div class="bg-white rounded-2xl shadow-xl p-6">
        <h3 class="text-2xl font-bold text-gray-800 mb-6">All Registered Customers</h3>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-gray-300 bg-gray-50">
                <th class="py-3 px-4 text-gray-700 font-semibold">Customer ID</th>
                <th class="py-3 px-4 text-gray-700 font-semibold">Username</th>
                <th class="py-3 px-4 text-gray-700 font-semibold">Email</th>
                <th class="py-3 px-4 text-gray-700 font-semibold">Created At</th>
              </tr>
            </thead>

            <tbody>

              <?php if (count($customers) > 0): ?>
                <?php foreach ($customers as $cust): ?>
                  <tr class="hover:bg-gray-50 transition border-b">
                    <td class="py-3 px-4 font-medium text-gray-800"><?= $cust['customer_id'] ?></td>
                    <td class="py-3 px-4"><?= $cust['username'] ?></td>
                    <td class="py-3 px-4"><?= $cust['email'] ?></td>
                    <td class="py-3 px-4 text-gray-600"><?= $cust['created_at'] ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="4" class="text-center py-5 text-gray-500">No customers found.</td>
                </tr>
              <?php endif; ?>

            </tbody>
          </table>
        </div>

      </div>
    </div>

  </div>

</body>
</html>
