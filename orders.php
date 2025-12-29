<?php
session_start();
include("Admin/config.php");

// Check login
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];

// -----------------------------
// FETCH ORDERS
// -----------------------------
$orderQuery = $conn->prepare("
    SELECT o.id, o.order_id, o.product_id, o.price, o.address, o.mobile, o.created_at, p.product_name, p.image
    FROM orders o
    JOIN products p ON o.product_id = p.product_id
    WHERE o.user_id = ?
    ORDER BY o.id DESC
");
$orderQuery->bind_param("s", $customer_id);
$orderQuery->execute();
$orderResult = $orderQuery->get_result();

// Group orders by order_id
$orders = [];
while($row = $orderResult->fetch_assoc()) {
    $oid = $row['order_id'];
    if (!isset($orders[$oid])) {
        $orders[$oid] = [
            'order_id' => $oid,
            'address' => $row['address'],
            'mobile' => $row['mobile'],
            'created_at' => $row['created_at'],
            'items' => []
        ];
    }
    $orders[$oid]['items'][] = [
        'product_id' => $row['product_id'],
        'product_name' => $row['product_name'],
        'price' => $row['price'],
        'image' => $row['image']
    ];
}

// -----------------------------
// FETCH WISHLIST COUNT
// -----------------------------
$wishlist_count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlist WHERE customer_id=?");
$wishlist_count_stmt->bind_param("s", $customer_id);
$wishlist_count_stmt->execute();
$wishlist_count_result = $wishlist_count_stmt->get_result()->fetch_assoc();
$wishlist_count = (int)($wishlist_count_result['total'] ?? 0);

// -----------------------------
// FETCH CART COUNT
// -----------------------------
$cart_count_stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE customer_id=?");
$cart_count_stmt->bind_param("s", $customer_id);
$cart_count_stmt->execute();
$cart_count_result = $cart_count_stmt->get_result()->fetch_assoc();
$cart_count = (int)($cart_count_result['total'] ?? 0);

// -----------------------------
// FETCH CATEGORIES AND SUBCATEGORIES
// -----------------------------
$categories = [];
$catQuery = $conn->query("SELECT * FROM categories ORDER BY category_id ASC");
if($catQuery && $catQuery->num_rows > 0){
    while($cat = $catQuery->fetch_assoc()){
        $catId = $cat['category_id'];
        $subcategories = [];
        $subQuery = $conn->prepare("SELECT * FROM subcategories WHERE category_id=? ORDER BY subcategory_id ASC");
        $subQuery->bind_param("s", $catId);
        $subQuery->execute();
        $subResult = $subQuery->get_result();
        while($sub = $subResult->fetch_assoc()){
            $subcategories[] = $sub;
        }
        $cat['subcategories'] = $subcategories;
        $categories[] = $cat;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Orders</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<script>
    // Mobile menu toggle
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');
        if (btn && menu) {
            btn.addEventListener('click', () => menu.classList.toggle('hidden'));
        }
    });
</script>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- HEADER -->
<header class="bg-white shadow-sm sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between h-20">
            <!-- Logo -->
            <a href="/" class="flex items-center">
                <img src="https://silverstore.in/cdn/shop/files/logo_200x.png?v=1613698462" alt="SilverStore" class="h-12 sm:h-14">
            </a>

            <!-- Desktop User/Wishlist/Cart -->
            <div class="hidden lg:flex items-center space-x-6">
                <?php if(isset($_SESSION['username'])): ?>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-purple-600 text-white flex items-center justify-center font-bold text-lg">
                            <?= strtoupper($_SESSION['username'][0]) ?>
                        </div>
                        <div>
                            <span class="font-medium"><?= htmlspecialchars($_SESSION['username']) ?></span><br>
                            <a href="logout.php" class="text-amber-600 text-sm hover:underline">Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="text-gray-700 hover:text-amber-600">Login</a>
                <?php endif; ?>

                <!-- Wishlist -->
                <a href="wishlist.php" class="relative text-gray-700 hover:text-amber-600">
                    <i class="fa-regular fa-heart text-2xl"></i>
                    <span class="absolute -top-2 -right-2 bg-amber-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                        <?= $wishlist_count ?>
                    </span>
                </a>

                <!-- Cart -->
                <a href="cart.php" class="relative text-gray-700 hover:text-amber-600">
                    <i class="fa-solid fa-bag-shopping text-2xl"></i>
                    <span class="absolute -top-2 -right-2 bg-amber-500 text-white text-xs font-bold h-5 w-5 flex items-center justify-center">
                        <?= $cart_count ?>
                    </span>
                </a>
            </div>

            <!-- Mobile Icons + Hamburger -->
            <div class="flex items-center gap-4 lg:hidden">
                <a href="wishlist.php" class="relative text-gray-700">
                    <i class="fa-regular fa-heart text-xl"></i>
                    <span class="absolute -top-1 -right-1 bg-amber-500 text-white text-xs rounded-full h-4 w-4 flex items-center justify-center text-[10px]">
                        <?= $wishlist_count ?>
                    </span>
                </a>
                <a href="cart.php" class="relative text-gray-700">
                    <i class="fa-solid fa-bag-shopping text-xl"></i>
                    <span class="absolute -top-1 -right-1 bg-amber-500 text-white text-xs rounded-full h-4 w-4 flex items-center justify-center text-[10px]">
                        <?= $cart_count ?>
                    </span>
                </a>
                <button id="mobile-menu-btn" class="text-gray-700 focus:outline-none">
                    <i class="fa-solid fa-bars text-2xl"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Menu Dropdown -->
    <div id="mobile-menu" class="hidden lg:hidden bg-white border-t border-gray-200">
        <div class="px-4 py-4 space-y-4">
            <?php if(isset($_SESSION['username'])): ?>
                <div class="flex items-center gap-3 pb-4 border-b">
                    <div class="w-10 h-10 rounded-full bg-purple-600 text-white flex items-center justify-center font-bold text-lg">
                        <?= strtoupper($_SESSION['username'][0]) ?>
                    </div>
                    <div>
                        <span class="font-medium block"><?= htmlspecialchars($_SESSION['username']) ?></span>
                        <a href="logout.php" class="text-amber-600 text-sm hover:underline">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="block text-gray-700 hover:text-amber-600 font-medium py-2">Login</a>
            <?php endif; ?>

            <!-- Mobile Categories -->
            <?php foreach($categories as $category): ?>
                <div class="py-2">
                    <div class="font-semibold text-gray-800"><?= htmlspecialchars($category['category_name']) ?></div>
                    <?php if(count($category['subcategories']) > 0): ?>
                        <div class="ml-4 mt-2 space-y-2">
                            <?php foreach($category['subcategories'] as $sub): ?>
                                <a href="view_product.php?subcategory_id=<?= urlencode($sub['subcategory_id']) ?>" 
                                   class="block text-gray-600 hover:text-amber-600 text-sm">
                                    <?= htmlspecialchars($sub['subcategory_name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</header>

<!-- DESKTOP NAVIGATION -->
<nav class="bg-[#0f172a] text-white hidden lg:block">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex justify-center py-5 space-x-10 text-sm font-medium tracking-wide">
            <?php foreach($categories as $category): ?>
                <?php if(count($category['subcategories']) > 0): ?>
                    <div class="relative group">
                        <button class="flex items-center hover:text-amber-400 transition">
                            <?= htmlspecialchars($category['category_name']) ?>
                            <svg class="w-4 h-4 ml-1 transition-transform group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div class="absolute top-full left-1/2 -translate-x-1/2 mt-3 w-64 bg-[#0f172a] rounded-2xl shadow-2xl border border-gray-700 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-50">
                            <div class="py-4 px-6 space-y-3 text-white font-medium">
                                <?php foreach($category['subcategories'] as $sub): ?>
                                    <a href="view_product.php?subcategory_id=<?= urlencode($sub['subcategory_id']) ?>" class="block hover:text-amber-400 transition">
                                        <?= htmlspecialchars($sub['subcategory_name']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="#" class="hover:text-amber-400 transition"><?= htmlspecialchars($category['category_name']) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</nav>

<!-- ORDERS LIST -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl sm:text-3xl font-bold mb-6 text-gray-800 text-center">My Orders</h1>

    <?php if(count($orders) > 0): ?>
        <div class="space-y-8">
            <?php foreach($orders as $order): ?>
                <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                    <!-- Order Header -->
                    <div class="bg-gray-50 px-6 py-4">
                        <h2 class="font-bold text-lg text-gray-800">Order ID: <?= htmlspecialchars($order['order_id']) ?></h2>
                        <p class="text-gray-600 mt-1">Placed on: <?= htmlspecialchars($order['created_at']) ?></p>
                        <div class="mt-2 text-sm text-gray-600">
                            <p>Address: <?= htmlspecialchars($order['address']) ?></p>
                            <p>Mobile: <?= htmlspecialchars($order['mobile']) ?></p>
                        </div>
                    </div>

                    <!-- Items List - Mobile Card View -->
                    <div class="lg:hidden divide-y divide-gray-200">
                        <?php foreach($order['items'] as $item): ?>
                            <div class="p-4 flex gap-4">
                                <img src="Admin/uploads/<?= htmlspecialchars($item['image']) ?>" 
                                     class="w-20 h-20 object-cover rounded-lg shadow-sm"
                                     alt="<?= htmlspecialchars($item['product_name']) ?>">
                                <div class="flex-1">
                                    <h3 class="font-medium text-gray-800"><?= htmlspecialchars($item['product_name']) ?></h3>
                                    <p class="text-amber-600 font-bold mt-1">₹<?= number_format($item['price'],2) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Items Table - Desktop View -->
                    <div class="hidden lg:block">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th class="px-6 py-4 text-left text-sm font-medium text-gray-700">Product</th>
                                    <th class="px-6 py-4 text-left text-sm font-medium text-gray-700">Price</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach($order['items'] as $item): ?>
                                    <tr>
                                        <td class="px-6 py-4 flex items-center gap-4">
                                            <img src="Admin/uploads/<?= htmlspecialchars($item['image']) ?>" 
                                                 class="w-16 h-16 object-cover rounded"
                                                 alt="<?= htmlspecialchars($item['product_name']) ?>">
                                            <span class="font-medium text-gray-800"><?= htmlspecialchars($item['product_name']) ?></span>
                                        </td>
                                        <td class="px-6 py-4 text-gray-800 font-medium">₹<?= number_format($item['price'],2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-gray-700 text-lg text-center mt-12">You have no orders yet. <a href="index.php" class="text-amber-500 underline hover:text-amber-600">Shop now</a>.</p>
    <?php endif; ?>
</div>

<!-- FOOTER -->
<footer class="bg-[#071426] text-gray-300 pt-12 pb-8 sm:pt-16 sm:pb-10 mt-auto">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 sm:gap-10">
    <!-- COLLECTIONS -->
    <div>
      <h3 class="text-lg sm:text-xl font-bold text-white mb-5">Collections</h3>
      <ul class="space-y-3 text-sm sm:text-[15px]">
        <li><a class="hover:text-white" href="#">Silver Coin & Bars</a></li>
        <li><a class="hover:text-white" href="#">Pooja Items</a></li>
        <li><a class="hover:text-white" href="#">92.5 Jewellery</a></li>
        <li><a class="hover:text-white" href="#">Silver Idols</a></li>
        <li><a class="hover:text-white" href="#">Ambe Ma Idols</a></li>
        <li><a class="hover:text-white" href="#">Antiques</a></li>
        <li><a class="hover:text-white" href="#">Baby Shower Gifts</a></li>
        <li><a class="hover:text-white" href="#">Corporate Gifts</a></li>
        <li><a class="hover:text-white font-medium underline" href="#">View All</a></li>
      </ul>
    </div>

    <!-- QUICK LINKS -->
    <div>
      <h3 class="text-lg sm:text-xl font-bold text-white mb-5">Quick Links</h3>
      <ul class="space-y-3 text-sm sm:text-[15px]">
        <li><a class="hover:text-white" href="#">All Products</a></li>
        <li><a class="hover:text-white" href="#">About Us</a></li>
        <li><a class="hover:text-white" href="#">Contact Us</a></li>
        <li><a class="hover:text-white" href="#">Blog</a></li>
        <li><a class="hover:text-white" href="#">Testimonials</a></li>
        <li><a class="hover:text-white" href="#">Delivery & Shipping Policy</a></li>
        <li><a class="hover:text-white" href="#">Cancellation & Returns</a></li>
        <li><a class="hover:text-white" href="#">Privacy Policy</a></li>
        <li><a class="hover:text-white" href="#">Terms & Conditions</a></li>
      </ul>
    </div>

    <!-- GET IN TOUCH -->
    <div>
      <h3 class="text-lg sm:text-xl font-bold text-white mb-5">Get in Touch</h3>
      <div class="flex items-start gap-3 mb-3">
        <i class="fa-solid fa-phone text-lg text-white mt-1"></i>
        <div>
          <p class="text-sm">Mobile – Whatsapp:</p>
          <p class="text-white font-semibold text-base sm:text-lg">+91 99249-60202</p>
        </div>
      </div>
      <ul class="space-y-3 text-sm sm:text-[15px]">
        <li class="flex gap-2"><i class="fa-solid fa-check text-white mt-1"></i> For International Shipping</li>
        <li class="flex gap-2"><i class="fa-solid fa-check text-white mt-1"></i> For Customization in Products</li>
        <li class="flex gap-2"><i class="fa-solid fa-check text-white mt-1"></i> Free Shipping on Orders Above ₹1990</li>
      </ul>
    </div>

    <!-- NEWSLETTER -->
    <div>
      <h3 class="text-lg sm:text-xl font-bold text-white mb-5">Newsletter Sign Up</h3>
      <p class="text-sm mb-4">Exclusive offers, promotions, deals and discounts from our store</p>
      <div class="mb-4">
        <input type="email" placeholder="Enter Your Email"
               class="w-full bg-transparent border border-gray-500 px-4 py-3 rounded-lg focus:outline-none focus:border-white text-sm">
      </div>
      <button class="bg-[#d1b27f] text-black font-semibold px-6 py-3 rounded-lg hover:bg-[#c39f68] w-full sm:w-auto">
        Subscribe
      </button>
    </div>
  </div>

  <div class="border-t border-gray-700 mt-10 pt-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row justify-between items-center gap-4 text-sm">
      <p class="text-gray-400 text-center lg:text-left">
        © 2025 <span class="text-white font-semibold">Silver Store</span>, All rights reserved.
      </p>
      <div class="flex items-center gap-3">
        <img src="https://i.ibb.co/9T7TfZ7/visa.png" class="h-7 sm:h-8">
        <img src="https://i.ibb.co/D7vPHLb/mastercard.png" class="h-7 sm:h-8">
        <img src="https://i.ibb.co/YWZqyxH/amex.png" class="h-7 sm:h-8">
        <img src="https://i.ibb.co/VDfV3yv/discover.png" class="h-7 sm:h-8">
      </div>
    </div>
  </div>
</footer>

</body>
</html>