<?php
// === CONFIGURATION ===
include(__DIR__ . "/Admin/config.php"); // Database connection
session_start();

// === CHECK LOGIN ===
if(!isset($_SESSION['customer_id'])){
    header("Location: login.php"); // Redirect to login
    exit;
}

$customer_id = $_SESSION['customer_id'];

// === FETCH CART ITEMS ===
$cartQuery = "SELECT c.id as cart_id, c.quantity, p.product_id, p.product_name, p.price, p.image
              FROM cart c
              JOIN products p ON c.product_id = p.product_id
              WHERE c.customer_id = ?";
$stmt = $conn->prepare($cartQuery);
$stmt->bind_param("s", $customer_id);
$stmt->execute();
$cartResult = $stmt->get_result();

// === CALCULATE TOTAL AND CART QUANTITY ===
$total = 0;
$cartQtyCount = 0; // for header badge
$cartItems = [];
while($row = $cartResult->fetch_assoc()){
    $row['subtotal'] = $row['price'] * $row['quantity'];
    $total += $row['subtotal'];
    $cartQtyCount += $row['quantity'];
    $cartItems[] = $row;
}

// === FETCH CATEGORIES FOR NAVBAR ===
$categories = [];
$catQuery = "SELECT * FROM categories ORDER BY category_id ASC";
$catResult = $conn->query($catQuery);
if($catResult->num_rows > 0){
    while($cat = $catResult->fetch_assoc()){
        $catId = $cat['category_id'];
        $subcategories = [];
        $subQuery = "SELECT * FROM subcategories WHERE category_id = ? ORDER BY subcategory_id ASC";
        $stmtSub = $conn->prepare($subQuery);
        $stmtSub->bind_param("s", $catId);
        $stmtSub->execute();
        $subResult = $stmtSub->get_result();
        while($sub = $subResult->fetch_assoc()){
            $subcategories[] = $sub;
        }
        $cat['subcategories'] = $subcategories;
        $categories[] = $cat;
    }
}

// === FETCH WISHLIST COUNT ===
$wishlist_count = 0;
$wishlist_stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlist WHERE customer_id=?");
$wishlist_stmt->bind_param("s", $customer_id);
$wishlist_stmt->execute();
$wishlist_result = $wishlist_stmt->get_result()->fetch_assoc();
$wishlist_count = (int)($wishlist_result['total'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Cart - Silver Store</title>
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
                <img src="https://silverstore.in/cdn/shop/files/logo_200x.png?v=1613698462" alt="SilverStore.in" class="h-12 sm:h-14">
            </a>

            <!-- Desktop Search -->
            <div class="flex-1 max-w-lg mx-8 hidden md:block">
                <div class="relative">
                    <input type="text" placeholder="Search product" class="w-full px-5 py-3 bg-gray-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 text-gray-700 text-sm">
                    <button class="absolute right-3 top-1/2 -translate-y-1/2">
                        <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Desktop Icons -->
            <div class="hidden lg:flex items-center space-x-6">
                <!-- Orders Icon -->
                <a href="orders.php" class="relative text-gray-700 hover:text-amber-600" title="My Orders">
                    <i class="fa-solid fa-box-open text-2xl"></i>
                </a>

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
                    <span class="absolute -top-2 -right-2 bg-amber-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                        <?= $cartQtyCount ?>
                    </span>
                </a>
            </div>

            <!-- Mobile Icons + Hamburger -->
            <div class="flex items-center gap-4 lg:hidden">
                <!-- Mobile Orders Icon -->
                <a href="orders.php" class="relative text-gray-700" title="My Orders">
                    <i class="fa-solid fa-box-open text-xl"></i>
                </a>

                <a href="wishlist.php" class="relative text-gray-700">
                    <i class="fa-regular fa-heart text-xl"></i>
                    <span class="absolute -top-1 -right-1 bg-amber-500 text-white text-xs rounded-full h-4 w-4 flex items-center justify-center text-[10px]">
                        <?= $wishlist_count ?>
                    </span>
                </a>
                <a href="cart.php" class="relative text-gray-700">
                    <i class="fa-solid fa-bag-shopping text-xl"></i>
                    <span class="absolute -top-1 -right-1 bg-amber-500 text-white text-xs rounded-full h-4 w-4 flex items-center justify-center text-[10px]">
                        <?= $cartQtyCount ?>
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
            <!-- Mobile Search -->
            <div class="relative">
                <input type="text" placeholder="Search product" class="w-full px-5 py-3 bg-gray-100 rounded-lg text-sm">
                <button class="absolute right-3 top-1/2 -translate-y-1/2">
                    <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </button>
            </div>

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

<!-- CART CONTENT -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl sm:text-3xl font-bold mb-6 text-gray-800">My Cart</h1>

    <?php if(count($cartItems) > 0): ?>
        <!-- Mobile Card View + Desktop Table View -->
        <div class="space-y-6 lg:space-y-0">
            <!-- Desktop Table -->
            <div class="hidden lg:block bg-white shadow rounded-lg overflow-hidden">
                <table class="w-full table-auto">
                    <thead class="bg-gray-50">
                        <tr class="text-left text-gray-700 uppercase text-xs tracking-wider">
                            <th class="px-6 py-4">Product</th>
                            <th class="px-6 py-4">Price</th>
                            <th class="px-6 py-4">Quantity</th>
                            <th class="px-6 py-4">Subtotal</th>
                            <th class="px-6 py-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                            <tr class="border-b hover:bg-gray-50 transition">
                                <td class="px-6 py-4 flex items-center gap-4">
                                    <img src="Admin/uploads/<?= htmlspecialchars($item['image']) ?>"
                                         onerror="this.src='Admin/uploads/no-image.png'"
                                         class="h-16 w-16 object-cover rounded"
                                         alt="<?= htmlspecialchars($item['product_name']) ?>">
                                    <span class="font-medium"><?= htmlspecialchars($item['product_name']) ?></span>
                                </td>
                                <td class="px-6 py-4">₹<?= number_format($item['price'],2) ?></td>
                                <td class="px-6 py-4">
                                    <form method="post" action="update_cart.php" class="flex items-center space-x-2">
                                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                        <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" class="w-20 border rounded px-3 py-1 text-sm">
                                        <button type="submit" class="bg-amber-500 text-white px-4 py-2 rounded hover:bg-amber-600 transition text-sm">Update</button>
                                    </form>
                                </td>
                                <td class="px-6 py-4 font-medium">₹<?= number_format($item['subtotal'],2) ?></td>
                                <td class="px-6 py-4">
                                    <a href="remove_cart.php?cart_id=<?= $item['cart_id'] ?>" class="text-red-500 hover:text-red-700 transition font-medium">Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="lg:hidden space-y-6">
                <?php foreach ($cartItems as $item): ?>
                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="flex gap-4 mb-4">
                            <img src="Admin/uploads/<?= htmlspecialchars($item['image']) ?>"
                                 onerror="this.src='Admin/uploads/no-image.png'"
                                 class="h-24 w-24 object-cover rounded"
                                 alt="<?= htmlspecialchars($item['product_name']) ?>">
                            <div class="flex-1">
                                <h3 class="font-medium text-gray-800"><?= htmlspecialchars($item['product_name']) ?></h3>
                                <p class="text-amber-600 font-bold mt-1">₹<?= number_format($item['price'],2) ?></p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between mb-4">
                            <span class="text-gray-700">Quantity:</span>
                            <form method="post" action="update_cart.php" class="flex items-center space-x-2">
                                <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" class="w-20 border rounded px-3 py-1 text-sm">
                                <button type="submit" class="bg-amber-500 text-white px-4 py-2 rounded hover:bg-amber-600 transition text-sm">Update</button>
                            </form>
                        </div>

                        <div class="flex justify-between items-center">
                            <span class="font-medium">Subtotal: ₹<?= number_format($item['subtotal'],2) ?></span>
                            <a href="remove_cart.php?cart_id=<?= $item['cart_id'] ?>" class="text-red-500 hover:text-red-700 transition font-medium">Remove</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Total & Checkout -->
            <div class="bg-white shadow rounded-lg p-6 mt-6">
                <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
                    <span class="text-xl sm:text-2xl font-bold text-gray-800">Total: ₹<?= number_format($total,2) ?></span>
                    <a href="place_order.php" class="w-full sm:w-auto text-center bg-amber-500 text-white px-8 py-3 rounded-lg hover:bg-amber-600 transition font-medium">Proceed to Checkout</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <p class="text-gray-700 text-lg text-center">Your cart is empty. <a href="index.php" class="text-amber-500 underline hover:text-amber-600">Shop now</a>.</p>
    <?php endif; ?>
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

      <h4 class="text-white font-bold mt-10 mb-4">Find Us On</h4>
      <div class="flex items-center gap-4">
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600"><i class="fa-brands fa-x-twitter text-xl"></i></a>
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600"><i class="fa-brands fa-facebook-f text-xl"></i></a>
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600"><i class="fa-brands fa-pinterest text-xl"></i></a>
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600"><i class="fa-brands fa-instagram text-xl"></i></a>
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600"><i class="fa-brands fa-tumblr text-xl"></i></a>
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600"><i class="fa-brands fa-youtube text-xl"></i></a>
      </div>
    </div>
  </div>

  <div class="border-t border-gray-700 mt-10 pt-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row justify-between items-center gap-4 text-sm">
      <p class="text-gray-400 text-center lg:text-left">© 2025 <span class="text-white font-semibold">Silver Store</span>, All rights reserved.</p>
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