<?php
/* ---------------------------------------------------------
   SMART CONFIG LOADER
--------------------------------------------------------- */
$configPaths = [
    "config.php",
    "../config.php",
    "../../config.php",
    "../../../config.php"
];

foreach ($configPaths as $path) {
    if (file_exists($path)) {
        include $path;
        break;
    }
}

if (!isset($conn)) {
    die("<b>ERROR:</b> config.php not found.");
}

/* ---------------------------------------------------------
    GET PRODUCT ID
--------------------------------------------------------- */
if (!isset($_GET['id'])) {
    die("Product ID missing.");
}

$id = intval($_GET['id']);

/* ---------------------------------------------------------
   FETCH PRODUCT
--------------------------------------------------------- */
$sql = "SELECT * FROM products WHERE id = $id LIMIT 1";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    die("Product not found.");
}

$product = $result->fetch_assoc();

/* ---------------------------------------------------------
   FETCH CATEGORIES + SUBCATEGORIES
--------------------------------------------------------- */
$cats = $conn->query("SELECT * FROM categories ORDER BY category_name ASC");
$subs = $conn->query("SELECT * FROM subcategories ORDER BY subcategory_name ASC");

/* ---------------------------------------------------------
   UPDATE PRODUCT
--------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_name = $_POST['product_name'];
    $subcategory_id = $_POST['subcategory_id'];
    $price = $_POST['price'];

    $imageName = $product['image']; // default old image

    // If new file uploaded
    if (!empty($_FILES['image']['name'])) {
        $imageName = time() . "_" . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], "uploads/" . $imageName);
    }

    $update = "UPDATE products SET 
               product_name='$product_name',
               subcategory_id='$subcategory_id',
               price='$price',
               image='$imageName'
               WHERE id=$id";

    if ($conn->query($update)) {
        echo "<script>alert('Product updated'); window.location='products.php';</script>";
    } else {
        echo "<script>alert('Error updating product');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-100">
<head>
  <meta charset="UTF-8">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
</head>

<body class="flex">

<!-- Sidebar (same UI) -->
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
      <a href="subcategories.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
        <i class="fas fa-list-ul text-lg"></i>
        <span class="font-medium">Subcategories</span>
      </a>
      <a href="products.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl bg-gray-800 transition">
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

<h1 class="text-3xl font-bold mb-6">Edit Product</h1>

<div class="bg-white p-8 shadow-xl rounded-2xl">

<form method="POST" enctype="multipart/form-data" class="space-y-6">

    <div>
        <label class="font-semibold">Product Name</label>
        <input type="text" name="product_name" value="<?= $product['product_name'] ?>" 
               class="w-full mt-1 px-4 py-2 border rounded-lg" required>
    </div>

    <div>
        <label class="font-semibold">Subcategory</label>
        <select name="subcategory_id" class="w-full mt-1 px-4 py-2 border rounded-lg" required>
            <option value="">Select Subcategory</option>
            <?php while ($s = $subs->fetch_assoc()): ?>
                <option value="<?= $s['subcategory_id'] ?>" 
                    <?= ($product['subcategory_id'] == $s['subcategory_id']) ? "selected" : "" ?>>
                    <?= $s['subcategory_name'] ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <div>
        <label class="font-semibold">Price</label>
        <input type="number" name="price" value="<?= $product['price'] ?>" 
               class="w-full mt-1 px-4 py-2 border rounded-lg" required>
    </div>

    <div>
        <label class="font-semibold">Current Image</label><br>
        <?php if ($product['image']): ?>
            <img src="uploads/<?= $product['image'] ?>" class="w-24 h-24 rounded-lg object-cover my-2">
        <?php else: ?>
            <p class="text-gray-400">No image</p>
        <?php endif; ?>

        <input type="file" name="image" class="mt-2">
    </div>

    <button type="submit" class="px-6 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
        Update Product
    </button>

</form>

</div>

</div>

</body>
</html>
