<?php
session_start();
require "config.php";

/* ================== FETCH ORDERS ================== */
$sql = "
    SELECT 
        o.id,
        o.order_id,
        o.user_id,
        o.product_id,
        o.price,
        o.address,
        o.mobile,
        o.created_at,
        p.product_name
    FROM orders o
    LEFT JOIN products p ON o.product_id = p.product_id
    ORDER BY o.created_at DESC
";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin | Orders</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>

<body class="bg-gray-100">

<!-- ================= SIDEBAR ================= -->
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
        <a href="products.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-gray-800 transition">
            <i class="fas fa-box-open text-lg"></i>
            <span class="font-medium">Products</span>
        </a>
        <a href="orders.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl bg-gray-800 transition">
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

<!-- ================= MAIN CONTENT ================= -->
<main class="ml-64 p-8 flex-1">
    <h1 class="text-3xl font-bold mb-6">Orders Management</h1>

    <div class="bg-white rounded-xl shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-white text-gray-800">
                <tr>
                    <th class="p-4">#</th>
                    <th class="p-4">Order ID</th>
                    <th class="p-4">User</th>
                    <th class="p-4">Product</th>
                    <th class="p-4">Price</th>
                    <th class="p-4">Mobile</th>
                    <th class="p-4">Date</th>
                    <th class="p-4 text-center">Action</th>
                </tr>
            </thead>

            <tbody>
            <?php if($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="p-4"><?= $row['id'] ?></td>

                    <td class="p-4 font-semibold text-indigo-600">
                        <?= htmlspecialchars($row['order_id']) ?>
                    </td>

                    <td class="p-4">
                        User #<?= $row['user_id'] ?>
                    </td>

                    <td class="p-4">
                        <?= htmlspecialchars($row['product_name'] ?? 'Product Deleted') ?><br>
                        <span class="text-xs text-gray-500">
                            PID: <?= $row['product_id'] ?>
                        </span>
                    </td>

                    <td class="p-4 font-semibold">
                        ₹<?= number_format($row['price'], 2) ?>
                    </td>

                    <td class="p-4">
                        <?= htmlspecialchars($row['mobile']) ?>
                    </td>

                    <td class="p-4">
                        <?= date("d M Y, h:i A", strtotime($row['created_at'])) ?>
                    </td>

                    <td class="p-4 text-center">
                        <button onclick="deleteOrder(<?= $row['id'] ?>)"
                            class="text-red-600 hover:underline font-medium">
                            Delete
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="p-6 text-center text-gray-500">
                        No orders found
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- ================= DELETE SCRIPT ================= -->
<script>
function deleteOrder(id) {
    if(confirm("Delete this order?")) {
        fetch("delete_order.php", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "id=" + id
        })
        .then(res => res.json())
        .then(data => {
            if(data.success){
                location.reload();
            } else {
                alert(data.error);
            }
        });
    }
}
</script>


</body>
</html>
