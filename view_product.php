<?php
session_start();
include(__DIR__ . "/Admin/config.php");

// Handle wishlist add (non-AJAX)
if (isset($_POST['add_wishlist']) && isset($_POST['product_id'])) {
    if (!isset($_SESSION['customer_id'])) {
        header("Location: login.php");
        exit;
    }
    $customer_id = mysqli_real_escape_string($conn, $_SESSION['customer_id']);
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);

    // Check if already in wishlist
    $check = $conn->query("SELECT id FROM wishlist WHERE customer_id='$customer_id' AND product_id='$product_id'");
    if ($check->num_rows === 0) {
        $conn->query("INSERT INTO wishlist (customer_id, product_id) VALUES ('$customer_id', '$product_id')");
    }
    header("Location: ".$_SERVER['REQUEST_URI']);
    exit;
}

// Handle add to cart (non-AJAX)
if (isset($_POST['add_cart']) && isset($_POST['product_id'])) {
    if (!isset($_SESSION['customer_id'])) {
        header("Location: login.php");
        exit;
    }
    $customer_id = mysqli_real_escape_string($conn, $_SESSION['customer_id']);
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);

    // Check if already in cart
    $check = $conn->query("SELECT id, quantity FROM cart WHERE customer_id='$customer_id' AND product_id='$product_id'");
    if ($check->num_rows === 0) {
        $conn->query("INSERT INTO cart (customer_id, product_id, quantity) VALUES ('$customer_id', '$product_id', 1)");
    } else {
        $row = $check->fetch_assoc();
        $newQty = $row['quantity'] + 1;
        $conn->query("UPDATE cart SET quantity='$newQty' WHERE id=".$row['id']);
    }
    header("Location: ".$_SERVER['REQUEST_URI']);
    exit;
}

// -------------------------
// 1. LOAD CATEGORIES + SUBCATEGORIES
// -------------------------
$categories = [];
$getCats = $conn->query("SELECT * FROM categories ORDER BY id ASC");
if ($getCats && $getCats->num_rows > 0) {
    while ($cat = $getCats->fetch_assoc()) {
        $catId = mysqli_real_escape_string($conn, $cat['category_id']);
        $subData = [];
        $sub = $conn->query("SELECT * FROM subcategories WHERE category_id='$catId' ORDER BY id ASC");
        if ($sub && $sub->num_rows > 0) {
            while ($s = $sub->fetch_assoc()) $subData[] = $s;
        }
        $categories[] = [
            "category_id" => $cat['category_id'],
            "category_name" => $cat['category_name'],
            "subcategories" => $subData
        ];
    }
}

// -------------------------
// 2. LOAD SUBCATEGORY + PRODUCTS
// -------------------------
if (!isset($_GET['subcategory_id'])) die("No subcategory selected.");
$sub_id = mysqli_real_escape_string($conn, $_GET['subcategory_id']);

// Subcategory info
$subQ = $conn->query("SELECT * FROM subcategories WHERE subcategory_id='$sub_id'");
if (!$subQ || $subQ->num_rows === 0) die("Subcategory not found.");
$subcategory = $subQ->fetch_assoc();

// Load products
$prodResult = $conn->query("SELECT * FROM products WHERE subcategory_id='$sub_id' ORDER BY id ASC");

// Fetch wishlist count
$wishlist_count = 0;
if (isset($_SESSION['customer_id'])) {
    $cid = mysqli_real_escape_string($conn, $_SESSION['customer_id']);
    $wc = $conn->query("SELECT COUNT(*) as total FROM wishlist WHERE customer_id='$cid'");
    if ($wc) $wishlist_count = $wc->fetch_assoc()['total'];
}

// Fetch cart count
$cart_count = $_SESSION['cart_count'] ?? 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($subcategory['subcategory_name']) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<script>
    // Simple mobile menu toggle
    document.addEventListener('DOMContentLoaded', () => {
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
        }
    });
</script>
</head>
<body class="bg-gray-100">

<!-- ================== HEADER ================== -->
<header class="bg-white shadow-sm sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between h-20">
            <!-- Logo -->
            <a href="/" class="flex items-center">
                <img src="https://silverstore.in/cdn/shop/files/logo_200x.png?v=1613698462" alt="SilverStore" class="h-12 sm:h-14">
            </a>

            <!-- Desktop: User, Wishlist, Cart -->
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
                    <span id="wishlist-count" class="absolute -top-2 -right-2 bg-amber-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                        <?= $wishlist_count ?>
                    </span>
                </a>

                <!-- Cart -->
                <a href="cart.php" class="relative text-gray-700 hover:text-amber-600">
                    <i class="fa-solid fa-bag-shopping text-2xl"></i>
                    <span id="cart-count" class="absolute -top-2 -right-2 bg-amber-500 text-white text-xs font-bold h-5 w-5 flex items-center justify-center">
                        <?= $cart_count ?>
                    </span>
                </a>
            </div>

            <!-- Mobile: Hamburger + Icons -->
            <div class="flex items-center gap-4 lg:hidden">
                <!-- Mobile Wishlist & Cart -->
                <div class="flex items-center gap-4">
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
                </div>

                <!-- Hamburger -->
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

<!-- NAVIGATION (Desktop Only) -->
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

<!-- ================== PRODUCT GRID ================== -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl sm:text-3xl font-bold mb-6"><?= htmlspecialchars($subcategory['subcategory_name']) ?></h1>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 sm:gap-8">
        <?php if($prodResult && $prodResult->num_rows > 0): ?>
            <?php while($p = $prodResult->fetch_assoc()): ?>
                <div class="bg-white rounded-xl shadow hover:shadow-xl transition flex flex-col overflow-hidden">
                    <div class="aspect-[3/4] w-full">
                        <img src="Admin/uploads/<?= htmlspecialchars($p['image']) ?>" 
                             alt="<?= htmlspecialchars($p['product_name']) ?>"
                             class="w-full h-full object-cover">
                    </div>
                    <div class="p-4 flex flex-col flex-grow">
                        <h2 class="font-semibold text-base sm:text-lg text-gray-800 line-clamp-2">
                            <?= htmlspecialchars($p['product_name']) ?>
                        </h2>
                        <p class="text-amber-500 font-bold mt-2 text-lg">₹<?= number_format($p['price'],2) ?></p>

                        <div class="mt-auto pt-4 flex items-center gap-3">
                            <!-- Buy Now -->
                            <a href="place_order.php?product_id=<?= urlencode($p['product_id']) ?>"
                               class="flex-1 text-center bg-amber-500 text-white py-3 rounded-lg font-medium hover:bg-amber-600 transition text-sm sm:text-base">
                               <span class="hidden xs:inline">Buy Now</span>
                               <span class="xs:hidden">Buy</span>
                            </a>

                            <!-- Add to Wishlist -->
                            <form method="POST" class="inline">
                                <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                <button type="submit" name="add_wishlist"
                                    class="w-11 h-11 flex items-center justify-center rounded-lg bg-white border border-amber-500 text-amber-500 hover:bg-amber-500 hover:text-white transition"
                                    title="Add to Wishlist">
                                    <i class="fa-regular fa-heart text-lg"></i>
                                </button>
                            </form>

                            <!-- Add to Cart -->
                            <form method="POST" class="inline">
                                <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                <button type="submit" name="add_cart"
                                    class="w-11 h-11 flex items-center justify-center rounded-lg bg-white border border-green-500 text-green-500 hover:bg-green-500 hover:text-white transition"
                                    title="Add to Cart">
                                    <i class="fa-solid fa-cart-plus text-lg"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-gray-500 col-span-full text-center py-10">No products found.</p>
        <?php endif; ?>
    </div>
</div>

<!-- FOOTER -->
<footer class="bg-[#071426] text-gray-300 pt-12 pb-8 sm:pt-16 sm:pb-10">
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