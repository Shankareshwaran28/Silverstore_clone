<?php 
include "config.php";

// Fetch categories
$cat = $conn->query("SELECT * FROM categories ORDER BY category_name ASC");

// Generate next Subcategory ID
$getID = $conn->query("SELECT MAX(id) AS max_id FROM subcategories");
$row = $getID->fetch_assoc();
$nextID = "SCAT" . str_pad($row['max_id'] + 1, 3, "0", STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Subcategory - SilverStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { margin-left: 256px; } /* Keeps content from overlapping sidebar */
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

    <!-- Fixed Sidebar -->
    <aside class="w-64 h-screen fixed bg-gradient-to-b from-gray-900 to-black text-gray-100 flex flex-col shadow-2xl top-0 left-0 z-50">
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
            <a href="categories.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
                <i class="fas fa-th-large text-lg"></i>
                <span class="font-medium">Categories</span>
            </a>
            <a href="subcategories.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl bg-gray-800 transition">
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

    <!-- Centered Main Content -->
    <div class="flex items-center justify-center min-h-screen">
        <main class="w-full max-w-2xl">
            <h2 class="text-3xl font-bold mb-8 text-gray-800 text-center">Add Subcategory</h2>

            <form action="insert_subcategory.php" method="POST" enctype="multipart/form-data" 
                  class="bg-white p-10 rounded-2xl shadow-2xl border border-gray-200">

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Subcategory ID</label>
                    <input type="text" name="subcategory_id" value="<?= $nextID ?>" readonly 
                           class="border p-3 w-full rounded-lg bg-gray-50 text-gray-600">
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Select Category</label>
                    <select name="category_id" class="border p-3 w-full rounded-lg" required>
                        <option value="">Select Category</option>
                        <?php while($c = $cat->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($c['category_id']) ?>">
                                <?= htmlspecialchars($c['category_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Subcategory Name</label>
                    <input type="text" name="subcategory_name" class="border p-3 w-full rounded-lg" required>
                </div>

                <div class="mb-8">
                    <label class="block text-gray-700 font-medium mb-2">Image</label>
                    <input type="file" name="image" class="border p-3 w-full rounded-lg" accept="image/*">
                </div>

                <div class="text-center">
                    <button type="submit" 
                            class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-10 py-4 rounded-lg transition duration-200 shadow-lg">
                        Save Subcategory
                    </button>
                </div>
            </form>
        </main>
    </div>

</body>
</html>