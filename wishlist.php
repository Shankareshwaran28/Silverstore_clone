<?php
session_start();
include("Admin/config.php");

// LOGIN CHECK
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];

// -----------------------------
// FETCH WISHLIST ITEMS
// -----------------------------
$wishlist_stmt = $conn->prepare("
    SELECT w.product_id, p.product_name, p.price, p.image 
    FROM wishlist w 
    JOIN products p ON w.product_id = p.product_id
    WHERE w.customer_id = ?
");
$wishlist_stmt->bind_param("s", $customer_id);
$wishlist_stmt->execute();
$wishlist = $wishlist_stmt->get_result();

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
<title>My Wishlist</title>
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

<!-- WISHLIST CONTENT -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl sm:text-3xl font-bold mb-6 text-gray-800 text-center">My Wishlist</h1>

    <?php if(isset($_GET['removed'])): ?>
        <p class="text-green-600 mb-4 font-semibold text-center">Item removed successfully.</p>
    <?php endif; ?>

    <?php if($wishlist->num_rows > 0): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <?php while($p = $wishlist->fetch_assoc()): ?>
                <div class="bg-white rounded-2xl shadow-md hover:shadow-xl transition flex flex-col overflow-hidden">
                    <!-- Product Image -->
                    <div class="aspect-[3/4] w-full overflow-hidden rounded-t-2xl">
                        <img src="Admin/uploads/<?= htmlspecialchars($p['image']) ?>" 
                             alt="<?= htmlspecialchars($p['product_name']) ?>"
                             class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                    </div>

                    <!-- Product Info -->
                    <div class="p-4 flex flex-col flex-grow">
                        <h2 class="font-semibold text-base sm:text-lg text-gray-800 mb-1 line-clamp-2">
                            <?= htmlspecialchars($p['product_name']) ?>
                        </h2>

                        <p class="text-amber-500 font-bold text-lg mb-4">
                            ₹<?= number_format($p['price'], 2) ?>
                        </p>

                        <div class="mt-auto flex flex-col gap-3">
                            <!-- View Button -->
                            <a href="view_product.php?product_id=<?= $p['product_id'] ?>" 
                               class="block text-center bg-amber-500 text-white py-2.5 rounded-lg hover:bg-amber-600 transition font-medium text-sm sm:text-base">
                                View
                            </a>

                            <!-- Remove Button -->
                            <a href="remove_from_wishlist.php?product_id=<?= $p['product_id'] ?>" 
                               class="flex items-center justify-center gap-2 text-white bg-red-500 hover:bg-red-600 py-2.5 rounded-lg transition font-medium text-sm sm:text-base">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7h6m-6 0V5a2 2 0 012-2h2a2 2 0 012 2v2" />
                                </svg>
                                Remove
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p class="text-gray-500 text-center text-lg mt-12">Your wishlist is empty.</p>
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