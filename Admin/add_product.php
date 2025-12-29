<?php
include "config.php";

// =============== Generate Product ID ===============
$code = "PRD";
$q = $conn->query("SELECT product_id FROM products ORDER BY id DESC LIMIT 1");

if ($q && $q->num_rows > 0) {
    $last = $q->fetch_assoc()['product_id'];
    $num = intval(substr($last, 3)) + 1;
    $product_id = "PRD" . str_pad($num, 3, "0", STR_PAD_LEFT);
} else {
    $product_id = "PRD001";
}

// =============== Fetch Subcategories ===============
$sub = $conn->query("SELECT * FROM subcategories ORDER BY subcategory_name ASC");

// =============== Handle Form Submission ===============
if (isset($_POST['add'])) {

    $pid = $product_id;
    $subid = $_POST['subcategory_id'];
    $pname = trim($_POST['product_name']);
    $price = $_POST['price'];

    // ---------- Image Upload ----------
    $filename = NULL;

    if (!empty($_FILES['image']['name'])) {

        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true); // auto create folder
        }

        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($ext, $allowed)) {
            $error = "Only JPG, PNG, GIF, WEBP allowed.";
        } else {
            // Unique filename
            $filename = time() . "_" . uniqid() . "." . $ext;

            $target_file = $upload_dir . $filename;

            if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $error = "Image upload failed!";
            }
        }
    }

    if (!isset($error)) {
        // ---------- FIXED SQL BINDING ----------
        $stmt = $conn->prepare("
            INSERT INTO products (product_id, subcategory_id, product_name, price, image)
            VALUES (?, ?, ?, ?, ?)
        ");

        // product_id (str), subcategory_id (str), product_name (str), price (double), image (str)
        $stmt->bind_param("sssds", $pid, $subid, $pname, $price, $filename);

        if ($stmt->execute()) {
            header("Location: products.php?added=1");
            exit();
        } else {
            $error = "Failed to add product. SQL Error: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - AdminPro</title>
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

    <!-- Perfectly Centered Main Content -->
    <div class="flex items-center justify-center min-h-screen">
        <main class="w-full max-w-2xl">
            <h2 class="text-3xl font-bold mb-8 text-gray-800 text-center">Add New Product</h2>

            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-6 py-4 rounded-lg mb-6 text-center">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" 
                  class="bg-white p-10 rounded-2xl shadow-2xl border border-gray-200">

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Product ID</label>
                    <input type="text" value="<?= $product_id ?>" readonly 
                           class="border p-3 w-full rounded-lg bg-gray-50 text-gray-600 font-mono">
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Select Subcategory <span class="text-red-500">*</span></label>
                    <select name="subcategory_id" required class="border p-3 w-full rounded-lg focus:ring-2 focus:ring-purple-500">
                        <option value="">-- Choose Subcategory --</option>
                        <?php 
                        $sub->data_seek(0); // Reset pointer
                        while($s = $sub->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($s['subcategory_id']) ?>">
                                <?= htmlspecialchars($s['subcategory_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Product Name <span class="text-red-500">*</span></label>
                    <input type="text" name="product_name" required placeholder="Enter product name"
                           class="border p-3 w-full rounded-lg focus:ring-2 focus:ring-purple-500">
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Price (₹) <span class="text-red-500">*</span></label>
                    <input type="number" name="price" step="0.01" min="0" required placeholder="0.00"
                           class="border p-3 w-full rounded-lg focus:ring-2 focus:ring-purple-500">
                </div>

                <div class="mb-8">
                    <label class="block text-gray-700 font-medium mb-2">Product Image</label>
                    <input type="file" name="image" accept="image/*"
                           class="border p-3 w-full rounded-lg bg-gray-50 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:bg-purple-600 file:text-white hover:file:bg-purple-700">
                    <p class="text-xs text-gray-500 mt-2">Supported: JPG, PNG, GIF, WebP (Optional)</p>
                </div>

                <div class="text-center">
                    <button type="submit" name="add"
                            class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-10 py-4 rounded-lg transition duration-300 shadow-lg transform hover:scale-105">
                        Save Product
                    </button>
                </div>
            </form>

            <div class="text-center mt-6">
                <a href="products.php" class="text-purple-600 hover:underline text-sm">
                    ← Back to Products
                </a>
            </div>
        </main>
    </div>

</body>
</html>