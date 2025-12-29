<?php 
// ---------- SAFE CONFIG LOADING ----------
$configPath1 = "config.php";
$configPath2 = "../config.php";
$configPath3 = "../../config.php";

if (file_exists($configPath1)) include $configPath1;
else if (file_exists($configPath2)) include $configPath2;
else if (file_exists($configPath3)) include $configPath3;
else {
    die("<h2 style='color:red; margin:20px;'>ERROR: config.php NOT FOUND</h2>
         <p>Place config.php in:</p>
         <p>1) same folder OR</p>
         <p>2) one folder up OR</p>
         <p>3) two folders up</p>");
}

// DB connection check
if (!isset($conn)) {
    die("<h2 style='color:red; margin:20px;'>ERROR: DB Connection not created. Check config.php</h2>");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Categories</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
</head>

<body class="bg-gray-100">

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
      <a href="categories.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl bg-gray-800 transition">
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


<!-- MAIN CONTENT -->
<div class="ml-64 p-8">

    <h1 class="text-3xl font-bold mb-6">Manage Categories</h1>

    <a href="add_category.php" class="px-4 py-2 bg-purple-600 text-white rounded-lg shadow hover:bg-purple-700">
        + Add Category
    </a>

    <div class="mt-6 bg-white shadow-xl rounded-2xl p-6">
        <table class="w-full text-left">
            <thead>
                <tr class="border-b">
                    <th class="py-3 px-4">#</th>
                    <th class="py-3 px-4">Category ID</th>
                    <th class="py-3 px-4">Category Name</th>
                    <th class="py-3 px-4">Action</th>
                </tr>
            </thead>

            <tbody>
                <?php 
                $sql = "SELECT * FROM categories ORDER BY id DESC";
                $result = $conn->query($sql);

                $sn = 1;

                if ($result && $result->num_rows > 0):
                    while($row = $result->fetch_assoc()):
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="py-3 px-4"><?php echo $sn++; ?></td>
                    <td class="py-3 px-4"><?php echo $row['category_id']; ?></td>
                    <td class="py-3 px-4"><?php echo $row['category_name']; ?></td>
                    <td class="py-3 px-4">
                        <a href="edit_category.php?id=<?php echo $row['id']; ?>" class="text-blue-600 font-semibold px-2">Edit</a>
                        <a href="delete_category.php?id=<?php echo $row['id']; ?>" 
                           class="text-red-600 font-semibold px-2" 
                           onclick="return confirm('Delete this category?')">Delete</a>
                    </td>
                </tr>
                <?php 
                    endwhile;
                else:
                ?>
                <tr>
                    <td colspan="4" class="py-3 text-center text-gray-500">No categories found</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
