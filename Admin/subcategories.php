<?php 
// Load config
$configPaths = ["config.php", "../config.php", "../../config.php"];
foreach ($configPaths as $path) {
    if (file_exists($path)) { 
        include $path; 
        break; 
    }
}

if (!isset($conn)) die("DB ERROR: config.php not found");

// Fetch all subcategories + category names
$sql = "SELECT s.*, c.category_name 
        FROM subcategories s
        LEFT JOIN categories c ON s.category_id = c.category_id
        ORDER BY s.id DESC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-100">

<head>
    <meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
</head>

<body class="flex">

<!-- ✅ FIXED: Sidebar placed directly (no include needed) -->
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

<!-- Content -->
<div class="ml-64 p-8 w-full">

    <h1 class="text-3xl font-bold mb-6">Manage Subcategories</h1>

    <a href="add_subcategory.php" class="px-4 py-2 bg-purple-600 text-white rounded-lg shadow hover:bg-purple-700">
        + Add Subcategory
    </a>

    <div class="mt-6 bg-white shadow-xl rounded-2xl p-6">
        <table class="w-full text-left">
            <thead>
                <tr class="border-b">
                    <th class="py-3 px-4">#</th>
                    <th class="py-3 px-4">Subcategory ID</th>
                    <th class="py-3 px-4">Subcategory Name</th>
                    <th class="py-3 px-4">Category</th>
                    <th class="py-3 px-4">Image</th>
                    <th class="py-3 px-4">Action</th>
                </tr>
            </thead>

            <tbody>
                <?php 
                $sl = 1;
                if ($result && $result->num_rows > 0):
                    while ($row = $result->fetch_assoc()):
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="py-3 px-4"><?= $sl++ ?></td>
                    <td class="py-3 px-4"><?= $row['subcategory_id'] ?></td>
                    <td class="py-3 px-4"><?= $row['subcategory_name'] ?></td>
                    <td class="py-3 px-4"><?= $row['category_name'] ?></td>
                    <td class="py-3 px-4">
                        <?php if ($row['image']): ?>
                            <img src="uploads/<?= $row['image'] ?>" class="w-14 h-14 rounded-lg object-cover">
                        <?php else: ?>
                            <span class="text-gray-400">No Image</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 px-4">
                        <a href="edit_subcategory.php?id=<?= $row['id'] ?>" class="text-blue-600 font-semibold px-2">Edit</a>
                        <a href="delete_subcategory.php?id=<?= $row['id'] ?>" 
                           class="text-red-600 font-semibold px-2"
                           onclick="return confirm('Delete this subcategory?')">Delete</a>
                    </td>
                </tr>
                <?php 
                    endwhile; 
                else: 
                ?>
                <tr>
                    <td colspan="6" class="py-3 text-center text-gray-500">No subcategories found</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
