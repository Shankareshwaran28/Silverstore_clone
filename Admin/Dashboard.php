<?php
include("config.php");

// ===== SAFE COUNTER FUNCTION (avoids crashes) =====
function getCount($conn, $tableName) {
    $check = mysqli_query($conn, "SHOW TABLES LIKE '$tableName'");
    if (mysqli_num_rows($check) == 0) {
        return 0; // table missing -> avoid error
    }
    $result = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM $tableName"));
    return $result['total'];
}

// ===== LIVE COUNTS =====
$category_count     = getCount($conn, "categories");
$subcategory_count  = getCount($conn, "subcategories");
$product_count      = getCount($conn, "products");
$order_count        = getCount($conn, "orders");     // safe
$customer_count     = getCount($conn, "users");  // safe
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-100">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard</title>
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
      <a href="Dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl sidebar-active hover:shadow-lg hover:shadow-purple-500/20">
        <i class="fas fa-tachometer-alt text-lg"></i>
        <span class="font-medium">Dashboard</span>
      </a>
      <a href="categories.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-th-large text-lg"></i>
        <span class="font-medium">Categories</span>
      </a>
      <a href="subcategories.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-list-ul text-lg"></i>
        <span class="font-medium">Subcategories</span>
      </a>
      <a href="products.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-box-open text-lg"></i>
        <span class="font-medium">Products</span>
      </a>
      <a href="orders.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-shopping-cart text-lg"></i>
        <span class="font-medium">Orders</span>
      </a>
      <a href="customer.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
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
        <h2 class="text-3xl font-bold text-gray-800">Dashboard Overview</h2>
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

    <!-- Stats Cards -->
    <div class="p-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">

      <!-- Products -->
      <div class="glass rounded-2xl p-6 hover-scale shadow-xl border border-white/20">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-300 text-sm">Total Products</p>
            <h2 class="text-4xl font-bold text-white mt-2"><?= $product_count ?></h2>
          </div>
          <i class="fas fa-box text-5xl text-purple-400 opacity-70"></i>
        </div>
      </div>

      <!-- Orders -->
      <div class="glass rounded-2xl p-6 hover-scale shadow-xl">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-300 text-sm">Total Orders</p>
            <h2 class="text-4xl font-bold text-white mt-2"><?= $order_count ?></h2>
          </div>
          <i class="fas fa-shopping-bag text-5xl text-pink-400 opacity-70"></i>
        </div>
      </div>

      <!-- Categories -->
      <div class="glass rounded-2xl p-6 hover-scale shadow-xl">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-300 text-sm">Categories</p>
            <h2 class="text-4xl font-bold text-white mt-2"><?= $category_count ?></h2>
          </div>
          <i class="fas fa-layer-group text-5xl text-yellow-400 opacity-70"></i>
        </div>
      </div>

      <!-- Customers -->
      <div class="glass rounded-2xl p-6 hover-scale shadow-xl">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-300 text-sm">Customers</p>
            <h2 class="text-4xl font-bold text-white mt-2"><?= $customer_count ?></h2>
          </div>
          <i class="fas fa-users text-5xl text-blue-400 opacity-70"></i>
        </div>
      </div>

    </div>

  </div>
</body>
</html>
