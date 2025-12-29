<?php
session_start();
require_once "Admin/config.php";

$errors = [];

/* ======================================================
   PROCESS LOGIN
====================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Basic Validation
    if ($email === '' || $password === '') {
        $errors[] = "Email and password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    // If no errors → validate user
    if (empty($errors)) {

        $stmt = $conn->prepare("
            SELECT id, customer_id, username, email, password
            FROM users
            WHERE email = ?
            LIMIT 1
        ");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {

                session_regenerate_id(true);

                // Set session values
                $_SESSION['user_id']     = $user['id'];
                $_SESSION['customer_id'] = $user['customer_id'];
                $_SESSION['username']    = $user['username'];
                $_SESSION['email']       = $user['email'];

                // Fetch wishlist count
                $w = $conn->prepare("SELECT COUNT(*) FROM wishlist WHERE customer_id = ?");
                $w->bind_param("s", $user['customer_id']);
                $w->execute();
                $w->bind_result($wishCount);
                $w->fetch();
                $_SESSION['wishlist_count'] = $wishCount;
                $w->close();

                // Fetch cart count (sum of quantity)
                $c = $conn->prepare("SELECT SUM(quantity) FROM cart WHERE customer_id=?");
                $c->bind_param("s", $user['customer_id']);
                $c->execute();
                $c->bind_result($cartCount);
                $c->fetch();
                $_SESSION['cart_count'] = (int)$cartCount;
                $c->close();

                header("Location: index.php");
                exit;

            } else {
                $errors[] = "Invalid email or password.";
            }
        } else {
            $errors[] = "Invalid email or password.";
        }
        $stmt->close();
    }
}

/* ======================================================
   HEADER DATA
====================================================== */

// Fetch categories + subcategories
$categories = [];
$catResult = $conn->query("SELECT * FROM categories ORDER BY id ASC");

if ($catResult && $catResult->num_rows > 0) {
    while ($cat = $catResult->fetch_assoc()) {
        $catIdSafe = mysqli_real_escape_string($conn, $cat['category_id']);
        $subResult = $conn->query("SELECT * FROM subcategories WHERE category_id='$catIdSafe' ORDER BY id ASC");
        $subcategories = ($subResult && $subResult->num_rows > 0)
            ? $subResult->fetch_all(MYSQLI_ASSOC)
            : [];

        $categories[] = [
            'category_id' => $cat['category_id'],
            'category_name' => $cat['category_name'],
            'subcategories' => $subcategories
        ];
    }
}

// Fetch wishlist + cart counts
$customer_id = $_SESSION['customer_id'] ?? null;
$wishlist_count = 0;
$cart_count = 0;

if ($customer_id && strpos($customer_id, 'GUEST-') !== 0) {
    $wishlist_count = $conn->query("SELECT COUNT(*) AS t FROM wishlist WHERE customer_id='$customer_id'")->fetch_assoc()['t'] ?? 0;
    $cart_count = $conn->query("SELECT SUM(quantity) AS t FROM cart WHERE customer_id='$customer_id'")->fetch_assoc()['t'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login</title>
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
            <a href="index.php" class="flex items-center">
                <img src="https://silverstore.in/cdn/shop/files/logo_200x.png?v=1613698462" alt="SilverStore" class="h-12 sm:h-14">
            </a>

            <!-- Desktop Search -->
            <div class="flex-1 max-w-lg mx-8 hidden md:block">
                <div class="relative">
                    <input type="text" placeholder="Search product" class="w-full px-5 py-3 bg-gray-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 text-gray-700 text-sm">
                    <button class="absolute right-3 top-1/2 -translate-y-1/2">
                        <i class="fa-solid fa-search text-gray-600"></i>
                    </button>
                </div>
            </div>

            <!-- Desktop Icons -->
            <div class="hidden lg:flex items-center space-x-6">
                <?php if (isset($_SESSION['username'])): ?>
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
                    <a href="login.php" class="text-gray-700 hover:text-amber-600 font-medium">Login</a>
                <?php endif; ?>

                <a href="wishlist.php" class="relative text-gray-700 hover:text-amber-600">
                    <i class="fa-regular fa-heart text-2xl"></i>
                    <span class="absolute -top-2 -right-2 bg-amber-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                        <?= $wishlist_count ?>
                    </span>
                </a>

                <a href="cart.php" class="relative text-gray-700 hover:text-amber-600">
                    <i class="fa-solid fa-bag-shopping text-2xl"></i>
                    <span class="absolute -top-2 -right-2 bg-amber-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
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
            <!-- Mobile Search -->
            <div class="relative">
                <input type="text" placeholder="Search product" class="w-full px-5 py-3 bg-gray-100 rounded-lg text-sm">
                <button class="absolute right-3 top-1/2 -translate-y-1/2">
                    <i class="fa-solid fa-search text-gray-600"></i>
                </button>
            </div>

            <?php if (isset($_SESSION['username'])): ?>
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
            <?php foreach ($categories as $category): ?>
                <div class="py-2">
                    <div class="font-semibold text-gray-800"><?= htmlspecialchars($category['category_name']) ?></div>
                    <?php if (count($category['subcategories']) > 0): ?>
                        <div class="ml-4 mt-2 space-y-2">
                            <?php foreach ($category['subcategories'] as $sub): ?>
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
            <?php foreach ($categories as $category): ?>
                <?php if (count($category['subcategories']) > 0): ?>
                    <div class="relative group">
                        <button class="flex items-center hover:text-amber-400 transition">
                            <?= htmlspecialchars($category['category_name']) ?>
                            <i class="fa-solid fa-chevron-down ml-1 text-xs group-hover:rotate-180 transition"></i>
                        </button>
                        <div class="absolute top-full left-1/2 -translate-x-1/2 mt-3 w-64 bg-[#0f172a] rounded-2xl shadow-2xl border border-gray-700 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-50">
                            <div class="py-4 px-6 space-y-3">
                                <?php foreach ($category['subcategories'] as $sub): ?>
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

<!-- LOGIN FORM -->
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-gray-50">
    <div class="bg-white w-full max-w-md rounded-2xl shadow-xl p-8 sm:p-10">
        <h2 class="text-3xl font-bold text-center mb-8 text-gray-800">Login</h2>

        <!-- Error Messages -->
        <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?php foreach ($errors as $err): ?>
                    <p class="text-sm"><?= htmlspecialchars($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div>
                <input type="email" name="email" placeholder="Email Address" required
                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-amber-500 text-gray-700">
            </div>

            <div>
                <input type="password" name="password" placeholder="Password" required
                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-amber-500 text-gray-700">
            </div>

            <button type="submit"
                    class="w-full bg-black text-white py-4 rounded-lg hover:bg-gray-800 transition font-medium text-lg">
                Login
            </button>

            <p class="text-center text-sm text-gray-600 mt-6">
                Don't have an account?
                <a href="register.php" class="text-amber-600 font-medium hover:underline">Register</a>
            </p>
        </form>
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