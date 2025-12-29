<?php
include "config.php";

// Securely get the ID
$id = (int)$_GET['id']; // Prevent SQL injection by casting to integer

// Fetch subcategory data safely
$stmt = $conn->prepare("SELECT * FROM subcategories WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Subcategory not found!");
}

// Fetch all categories
$cat = $conn->query("SELECT * FROM categories ORDER BY category_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Subcategory - SilverStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { margin-left: 256px; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

    <!-- Fixed Sidebar -->
    <aside class="w-64 h-screen fixed bg-gradient-to-b from-gray-900 to-black text-gray-100 flex flex-col shadow-2xl top-0 left-0 z-50">
        <div class="p-6 border-b border-gray-800">
            <h1 class="text-2xl font-bold bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">
                AdminPro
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
            <h2 class="text-3xl font-bold mb-8 text-gray-800 text-center">Edit Subcategory</h2>

            <form action="update_subcategory.php" method="POST" enctype="multipart/form-data" 
                  class="bg-white p-10 rounded-2xl shadow-2xl border border-gray-200">

                <input type="hidden" name="id" value="<?= $data['id'] ?>">

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Subcategory ID</label>
                    <input type="text" name="subcategory_id" value="<?= htmlspecialchars($data['subcategory_id']) ?>" 
                           readonly class="border p-3 w-full rounded-lg bg-gray-50 text-gray-600">
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Select Category</label>
                    <select name="category_id" class="border p-3 w-full rounded-lg" required>
                        <option value="">-- Select Category --</option>
                        <?php while($c = $cat->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($c['category_id']) ?>" 
                                <?= $c['category_id'] == $data['category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['category_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Subcategory Name</label>
                    <input type="text" name="subcategory_name" value="<?= htmlspecialchars($data['subcategory_name']) ?>" 
                           class="border p-3 w-full rounded-lg" required>
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Current Image</label>
                    <?php if($data['image'] && file_exists("uploads/" . $data['image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($data['image']) ?>" alt="Current Image" 
                             class="w-32 h-32 object-cover rounded-lg border shadow-md">
                    <?php else: ?>
                        <p class="text-gray-500 text-sm">No image uploaded</p>
                    <?php endif; ?>
                </div>

                <div class="mb-8">
                    <label class="block text-gray-700 font-medium mb-2">Change Image (Optional)</label>
                    <input type="file" name="image" accept="image/*" 
                           class="border p-3 w-full rounded-lg bg-gray-50">
                    <p class="text-xs text-gray-500 mt-1">Leave empty to keep current image</p>
                </div>

                <div class="text-center">
                    <button type="submit" 
                            class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-10 py-4 rounded-lg transition duration-200 shadow-lg transform hover:scale-105">
                        Update Subcategory
                    </button>
                </div>
            </form>

            <div class="text-center mt-6">
                <a href="subcategories.php" class="text-purple-600 hover:underline text-sm">
                    ← Back to Subcategories
                </a>
            </div>
        </main>
    </div>

</body>
</html>