<?php 
include "config.php";
include "generate_id.php";

$catID = generateCategoryID($conn);

if(isset($_POST['submit'])) {
    $name = $_POST['category_name'];

    $stmt = $conn->prepare("INSERT INTO categories (category_id, category_name) VALUES (?, ?)");
    $stmt->bind_param("ss", $catID, $name);
    $stmt->execute();

    header("Location: categories.php");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Category</title>
<script src="https://cdn.tailwindcss.com"></script>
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
      <a href="#" class="flex items-center space-x-3 px-4 py-3 rounded-xl sidebar-active hover:shadow-lg hover:shadow-purple-500/20">
        <i class="fas fa-tachometer-alt text-lg"></i>
        <span class="font-medium">Dashboard</span>
      </a>
      <a href="categories.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-th-large text-lg"></i>
        <span class="font-medium">Categories</span>
      </a>
      <a href="#" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-list-ul text-lg"></i>
        <span class="font-medium">Subcategories</span>
      </a>
      <a href="#" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-box-open text-lg"></i>
        <span class="font-medium">Products</span>
      </a>
      <a href="#" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-shopping-cart text-lg"></i>
        <span class="font-medium">Orders</span>
      </a>
      <a href="#" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-users text-lg"></i>
        <span class="font-medium">Customers</span>
      </a>
    </nav>

    <div class="p-4 border-t border-gray-800">
      <a href="#" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-red-900/50 text-red-400 transition">
        <i class="fas fa-sign-out-alt"></i>
        <span class="font-medium">Sign Out</span>
      </a>
    </div>
  </aside>

<div class="ml-64 p-8">

    <h1 class="text-3xl font-bold mb-6">Add Category</h1>

    <form method="POST" class="bg-white shadow-xl rounded-2xl p-6 w-1/2">

        <label class="font-semibold">Category ID</label>
        <input type="text" value="<?php echo $catID; ?>" disabled
               class="w-full p-3 border rounded-lg bg-gray-100">

        <label class="font-semibold mt-4 block">Category Name</label>
        <input type="text" name="category_name" required
               class="w-full p-3 border rounded-lg">

        <button name="submit" class="mt-5 px-6 py-3 bg-purple-600 text-white rounded-lg shadow hover:bg-purple-700">
            Save
        </button>
    </form>

</div>

</body>
</html>
