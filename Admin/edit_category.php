<?php 
include "config.php";

$id = $_GET['id'];
$sql = "SELECT * FROM categories WHERE id = $id";
$row = $conn->query($sql)->fetch_assoc();

if(isset($_POST['submit'])) {
    $name = $_POST['category_name'];

    $stmt = $conn->prepare("UPDATE categories SET category_name=? WHERE id=?");
    $stmt->bind_param("si", $name, $id);
    $stmt->execute();

    header("Location: categories.php");
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Category</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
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

<body class="bg-gray-100">

<div class="ml-64 p-8">

    <h1 class="text-3xl font-bold mb-6">Edit Category</h1>

    <form method="POST" class="bg-white shadow-xl rounded-2xl p-6 w-1/2">

        <label class="font-semibold">Category ID</label>
        <input type="text" value="<?php echo $row['category_id']; ?>" disabled
               class="w-full p-3 border rounded-lg bg-gray-100">

        <label class="font-semibold mt-4 block">Category Name</label>
        <input type="text" name="category_name" value="<?php echo $row['category_name']; ?>" required
               class="w-full p-3 border rounded-lg">

        <button name="submit" class="mt-5 px-6 py-3 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700">
            Update
        </button>

    </form>

</div>

</body>
</html>
