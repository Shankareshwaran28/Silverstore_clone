<?php
session_start();
include("Admin/config.php");

// CUSTOMER SESSION
$customer_id = $_SESSION['customer_id'] ?? "GUEST-" . rand(1000,9999);
$_SESSION['customer_id'] = $customer_id;

// Fetch categories & subcategories
$categories = [];
$catQuery = "SELECT * FROM categories ORDER BY id ASC";
$catResult = $conn->query($catQuery);

if($catResult && $catResult->num_rows > 0){
    while($cat = $catResult->fetch_assoc()){
        $catIdSafe = mysqli_real_escape_string($conn, $cat['category_id']);
        $subcategories = [];
        $subQuery = "SELECT * FROM subcategories WHERE category_id='$catIdSafe' ORDER BY id ASC";
        $subResult = $conn->query($subQuery);
        if($subResult && $subResult->num_rows > 0){
            while($sub = $subResult->fetch_assoc()){
                $subcategories[] = $sub;
            }
        }
        $categories[] = [
            'category_id' => $cat['category_id'],
            'category_name' => $cat['category_name'],
            'subcategories' => $subcategories
        ];
    }
}

// Fetch latest 8 products
$prodResult = $conn->query("SELECT * FROM products ORDER BY id DESC LIMIT 8");

// Fetch wishlist count
$wishlist_count = 0;
if ($customer_id && strpos($customer_id, 'GUEST-') !== 0) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlist WHERE customer_id=?");
    $stmt->bind_param("s", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $wishlist_count = (int)($result['total'] ?? 0);
}

// Fetch cart count
$cart_count = 0;
if ($customer_id && strpos($customer_id, 'GUEST-') !== 0) {
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE customer_id=?");
    $stmt->bind_param("s", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $cart_count = (int)($result['total'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>SilverStore.in - Certified Silver Articles</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <style>
    .font-playfair { font-family: 'Playfair Display', serif; }
    .font-inter { font-family: 'Inter', sans-serif; }
  </style>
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
<body class="bg-white">

<!-- HEADER -->
<header class="bg-white shadow-sm sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4">
    <div class="flex items-center justify-between h-20">
      <!-- Logo -->
      <a href="/" class="flex items-center">
        <img src="https://silverstore.in/cdn/shop/files/logo_200x.png?v=1613698462" alt="SilverStore" class="h-12 sm:h-14">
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
          <a href="login.php" class="flex items-center gap-2 text-gray-700 hover:text-amber-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 6.75a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a8.25 8.25 0 1116 0v.75H4.5v-.75z" />
            </svg>
            Login
          </a>
        <?php endif; ?>

        <div class="hidden lg:flex items-center space-x-6">
                <!-- Orders Icon -->
                <a href="orders.php" class="relative text-gray-700 hover:text-amber-600" title="My Orders">
                    <i class="fa-solid fa-box-open text-2xl"></i>
                </a>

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
          <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
          </svg>
        </button>
      </div>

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
                <a href="view_product.php?subcategory_id=<?= urlencode($sub['subcategory_id']) ?>" class="block text-gray-600 hover:text-amber-600 text-sm">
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
  <!-- HERO SECTION (Exact Match with Video + Rounded Arrow) -->
  <section class="relative h-screen flex items-center justify-center overflow-hidden">
    <!-- Background Video -->
    <video autoplay muted loop playsinline class="absolute inset-0 w-full h-full object-cover">
      <source src="Silver dinner set - Nakshi work - Asha pattern - 990 Bis hallmarked - www.silverstore.in.publer.com.mp4" type="video/mp4">
      <!-- Fallback: Use official video or this premium silver one -->
      <source src="https://assets.mixkit.co/videos/preview/mixkit-elegant-silver-jewelry-and-coins-rotating-12466-large.mp4" type="video/mp4">
    </video>

    <!-- Overlay -->
    <div class="absolute inset-0 bg-black/50"></div>

    <!-- Hero Content -->
    <div class="relative text-center px-6 z-10">
      <h1 class="text-5xl md:text-7xl font-bold text-white font-playfair leading-tight">
        990 BIS Hallmark Silver,<br>
        <span class="text-amber-400"></span>
      </h1>
      <p class="text-5xl md:text-7xl font-bold text-white font-playfair leading-tight">
       40 Years of Legacy
      </p>
       <p class="text-5xl md:text-7xl font-bold text-white font-playfair leading-tight">
       5000+ Silver articles designs
      </p>
    </div>

  </section>


  <!-- Trust Bar Section - Quality, Price, Trust -->
<section class="bg-gray-50 py-12 md:py-16">
  <div class="max-w-7xl mx-auto px-6 md:px-12 relative">
    <!-- Trust Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-10 text-center max-w-5xl mx-auto">

      <!-- Quality -->
      <div class="flex flex-col items-center group">
        <div class="mb-5 p-6 bg-white rounded-full shadow-md group-hover:shadow-xl transition-shadow">
          <svg class="w-14 h-14 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" 
                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
          </svg>
        </div>
        <h3 class="text-2xl font-bold text-gray-900 mb-2">Quality</h3>
        <p class="text-gray-600 text-lg leading-relaxed">
          99.9% Pure Silver with BIS Hallmark
        </p>
      </div>

      <!-- Price -->
      <div class="flex flex-col items-center group">
        <div class="mb-5 p-6 bg-white rounded-full shadow-md group-hover:shadow-xl transition-shadow">
          <svg class="w-14 h-14 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" 
                  d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
        </div>
        <h3 class="text-2xl font-bold text-gray-900 mb-2">Price</h3>
        <p class="text-gray-600 text-lg leading-relaxed">
          Wholesale Pricing
        </p>
      </div>

      <!-- Trust -->
      <div class="flex flex-col items-center group">
        <div class="mb-5 p-6 bg-white rounded-full shadow-md group-hover:shadow-xl transition-shadow">
          <svg class="w-14 h-14 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" 
                  d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
          </svg>
        </div>
        <h3 class="text-2xl font-bold text-gray-900 mb-2">Trust</h3>
        <p class="text-gray-600 text-lg leading-relaxed">
          45 years of legacy of best service<br>with 1000s of customer testimonials
        </p>
      </div>

    </div>
  </div>
</section>

<!-- ===================== CUSTOMER REVIEWS SECTION ===================== -->
<section class="py-16 md:py-20 bg-gray-50 relative overflow-hidden">
  <div class="max-w-7xl mx-auto px-6 md:px-12">

    <!-- Heading -->
    <div class="text-center mb-12">
      <h2 class="text-4xl md:text-5xl font-bold text-gray-900 font-playfair">
        Customer Reviews
      </h2>

      <!-- Rating Summary -->
      <div class="flex items-center justify-center mt-4 gap-2">
        <div class="flex text-amber-500">
          <!-- 5 Stars -->
          <!-- Star SVG -->
          <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20">
            <path
              d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
          </svg>

          <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20">
            <path
              d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
          </svg>

          <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20">
            <path
              d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
          </svg>

          <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20">
            <path
              d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
          </svg>

          <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20">
            <path
              d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
          </svg>
        </div>

        <span class="text-gray-700 font-medium">214 Reviews</span>
      </div>
    </div>

    <!-- ===================== REVIEWS GRID ===================== -->
    <div class="relative">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 auto-rows-fr">

        <!-- ===================== Review Card 1 ===================== -->
        <div class="bg-white rounded-2xl shadow-lg p-6 hover:shadow-xl transition">
          <div class="flex items-center justify-between mb-4">
            <!-- Stars -->
            <div class="flex text-amber-500">
              <!-- Repeat Star 5 times -->
              <svg class="w-5 h-5 fill-current" viewBox="0 0 20 20">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
              </svg>
            </div>
            <span class="text-sm text-gray-500">11/12/2025</span>
          </div>

          <div class="flex gap-4">
            <img src="download (3).jpg"
              class="w-20 h-20 rounded-lg object-cover shadow">

            <div>
              <h4 class="font-semibold text-gray-900">
                Best Manufacturer and supplier of Authentic Silver Product
              </h4>

              <p class="text-gray-700 mt-2">Dr. D.</p>
            </div>
          </div>
        </div>

        <!-- ===================== Review Card 2 ===================== -->
        <div class="bg-white rounded-2xl shadow-lg p-6 hover:shadow-xl transition">
          <div class="flex items-center justify-between mb-4">
            <div class="flex text-amber-500">
              <!-- 5 stars -->
                <svg class="w-5 h-5 fill-current" viewBox="0 0 20 20">
                  <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                </svg>
            </div>

            <span class="text-sm text-gray-500">10/03/2025</span>
          </div>

          <div class="flex gap-4">
            <img src="Shop Silver Gift Items _ PNG Jewellers _ Unique Silver Items Online.jpg"
              class="w-20 h-20 rounded-lg object-cover shadow">

            <div>
              <h4 class="font-semibold text-gray-900">Wonderful</h4>
              <p class="text-gray-700 mt-2">
                Great product and service as usual! Special thanks to Mr. Ketul
              </p>
              <p class="text-gray-700 mt-3 font-medium">Kesehvven L.</p>
            </div>
          </div>
        </div>

        <!-- ===================== Review Card 3 ===================== -->
        <div class="bg-white rounded-2xl shadow-lg p-6 hover:shadow-xl transition">
          <div class="flex items-center justify-between mb-4">
            <!-- Stars -->
            <div class="flex text-amber-500">
                <svg class="w-5 h-5 fill-current" viewBox="0 0 20 20">
                  <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                </svg>

            </div>

            <span class="text-sm text-gray-500">08/02/2025</span>
          </div>

          <div class="flex gap-4">
            <img src="SILVER ITEMS - Google Search.jpg"
              class="w-20 h-20 rounded-lg object-cover shadow">

            <div>
              <h4 class="font-semibold text-gray-900">
                Review on purchase of silver glass
              </h4>

              <p class="text-gray-700 mt-2">
                Good service <br> Nice product
              </p>

              <p class="text-gray-700 mt-3 font-medium">Shailendra R.</p>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>


<!-- Category Cards with STRONG Image Expand + Overlay -->
<section class="py-16 md:py-24 bg-gray-50">
  <div class="max-w-7xl mx-auto px-6 md:px-12">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-10">

      <!-- Card 1: Antiques -->
      <div class="relative group overflow-hidden rounded-3xl shadow-2xl bg-black">
        <a href="#" class="block relative">
          <!-- Image with BIG ZOOM -->
          <div class="relative overflow-hidden">
            <img 
              src="SILVERCO SILVER CHATTER.jpg" 
              alt="Antiques" 
              class="w-full h-96 md:h-[500px] object-cover object-center 
                       transition-all duration-1000 ease-out
                       group-hover:scale-125 
                       group-hover:rotate-2" 
            />
          </div>

          <!-- Dark Overlay + Text (Appears on Hover) -->
          <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/50 to-transparent 
                          opacity-0 group-hover:opacity-100 transition-opacity duration-700 
                          flex items-end justify-start p-10">
            <div class="transform translate-y-10 group-hover:translate-y-0 transition-transform duration-700">
              <p class="text-amber-400 text-sm font-bold uppercase tracking-widest mb-2">Best Sellers</p>
              <h3 class="text-5xl md:text-6xl font-bold text-amber-300 leading-tight font-playfair">
                Antiques
              </h3>
              <p class="text-white/90 text-lg mt-3 max-w-md">
                Heritage silver pieces crafted with centuries-old artistry
              </p>
            </div>
          </div>
        </a>
      </div>

      <!-- Card 2: Silver Gift Products (Golden Theme) -->
      <div class="relative group overflow-hidden rounded-3xl shadow-2xl">
        <a href="#" class="block relative">
          <img 
            src="download (4).jpg" 
            alt="Silver Gifts" 
            class="w-full h-96 md:h-[500px] object-cover object-center 
                     transition-all duration-1000 ease-out
                     group-hover:scale-130 
                     group-hover:-rotate-1" 
          />

          <!-- Golden Overlay + Text -->
          <div class="absolute inset-0 bg-gradient-to-t from-amber-950/95 via-amber-900/60 to-transparent 
                          opacity-0 group-hover:opacity-100 transition-opacity duration-700 
                          flex items-center justify-center">
            <div class="text-center transform scale-75 group-hover:scale-100 transition-transform duration-700">
              <h3 class="text-6xl md:text-7xl font-bold text-white leading-tight font-playfair">
                Silver Gift<br>Products
              </h3>
              <p class="text-amber-200 text-xl mt-4 font-medium">
                Make every moment unforgettable
              </p>
            </div>
          </div>
        </a>
      </div>

      <!-- Card 3: Silver Idols -->
      <div class="relative group overflow-hidden rounded-3xl shadow-2xl bg-black">
        <a href="#" class="block relative">

          <img 
            src="Joyalukkas 92_5 Purity Lord Ganesh Silver Idol.jpg" 
            alt="Silver Idols" 
            class="w-full h-96 md:h-[500px] object-cover object-center 
                     transition-all duration-1000 ease-out
                     group-hover:scale-125 
                     group-hover:rotate-3" 
          />

          <!-- Overlay + Text -->
          <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/50 to-transparent 
                          opacity-0 group-hover:opacity-100 transition-opacity duration-700 
                          flex items-end justify-end p-10">
            <div class="transform translate-y-10 group-hover:translate-y-0 transition-transform duration-700 text-right">
              <h3 class="text-5xl md:text-6xl font-bold text-amber-300 leading-tight font-playfair">
                Silver Idols
              </h3>
              <p class="text-white/90 text-lg mt-3 max-w-md">
                Divine craftsmanship in pure 99.9% silver
              </p>
            </div>
          </div>
        </a>
      </div>

    </div>
  </div>
</section>


<!-- Featured Categories Section - NO RED RIBBON -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 lg:px-8">

        <!-- Title + View All -->
        <div class="flex justify-between items-center mb-12">
            <h2 class="text-4xl font-playfair font-bold text-gray-900">Featured Categories</h2>

            <a href="#" class="text-amber-600 text-xl font-semibold hover:text-amber-700 transition">
                View all ›
            </a>
        </div>

        <div class="flex gap-10">

            <!-- Sidebar -->
            <aside class="w-64 lg:w-72 shrink-0">
                <div class="bg-white rounded-2xl shadow border overflow-hidden">

                    <!-- Active Category -->
                    <div class="relative bg-[#0F1D3A] text-white font-semibold text-lg px-6 py-4 rounded-t-2xl">
                        999 Pure Silverware
                        <span class="absolute top-1/2 right-[-12px] -translate-y-1/2 
                            w-0 h-0 border-t-8 border-b-8 border-l-8 border-transparent 
                            border-l-[#0F1D3A]"></span>
                    </div>

                    <ul class="p-4 space-y-1">
                        <li><a href="#" class="block px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-100 text-[17px]">999 Pure Silver Coins and Bars</a></li>
                        <li><a href="#" class="block px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-100 text-[17px]">Puja Articles</a></li>
                        <li><a href="#" class="block px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-100 text-[17px]">Corporate Gifts</a></li>
                        <li><a href="#" class="block px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-100 text-[17px]">92.5 Sterling Silver Jewellery</a></li>
                    </ul>

                </div>
            </aside>

            <!-- PRODUCT GRID (1 row → 4 columns) -->
            <div class="flex-1">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">

                    <!-- Card 1 -->
                    <div class="bg-[#F7F7F9] p-5 rounded-2xl shadow-sm hover:shadow-lg transition h-[430px] flex flex-col">
                        <img src="Shop Silver Gift Items _ PNG Jewellers _ Unique Silver Items Online.jpg" 
                             class="w-full h-56 rounded-xl object-cover mb-4" alt="">
                        <h3 class="text-gray-900 font-medium text-[17px] leading-relaxed line-clamp-2 flex-grow">
                            999 Pure Silver Dinner Set / Thali Set – Ashapura Pattern With BIS Hallmark
                        </h3>
                        <p class="text-gray-700 mt-2 flex items-center gap-1">⭐⭐⭐⭐✩ (10)</p>
                        <p class="text-[#0F1D3A] mt-2 text-xl font-bold">Rs. 295,148.14</p>
                    </div>

                    <!-- Card 2 -->
                    <div class="bg-[#F7F7F9] p-5 rounded-2xl shadow-sm hover:shadow-lg transition h-[430px] flex flex-col">
                        <img src="SILVERCO SILVER CHATTER.jpg" 
                             class="w-full h-56 rounded-xl object-cover mb-4" alt="">
                        <h3 class="text-gray-900 font-medium text-[17px] leading-relaxed line-clamp-2 flex-grow">
                            Silver Dinner Set - 999 Pure Silver With BIS Hallmark
                        </h3>
                        <p class="text-gray-700 mt-2 flex items-center gap-1">⭐⭐⭐⭐⭐ (4)</p>
                        <p class="text-[#0F1D3A] mt-2 text-xl font-bold">Rs. 263,183.76</p>
                    </div>

                    <!-- Card 3 -->
                    <div class="bg-[#F7F7F9] p-5 rounded-2xl shadow-sm hover:shadow-lg transition h-[430px] flex flex-col">
                        <img src="download (3).jpg" 
                             class="w-full h-56 rounded-xl object-cover mb-4" alt="">
                        <h3 class="text-gray-900 font-medium text-[17px] leading-relaxed line-clamp-2 flex-grow">
                            Silver Dinner Set / Thali Set with 990 BIS Hallmark
                        </h3>
                        <p class="text-gray-700 mt-2 flex items-center gap-1">⭐⭐⭐⭐⭐ (5)</p>
                        <p class="text-[#0F1D3A] mt-2 text-xl font-bold">Rs. 275,481.97</p>
                    </div>

                    <!-- Card 4 -->
                    <div class="bg-[#F7F7F9] p-5 rounded-2xl shadow-sm hover:shadow-lg transition h-[430px] flex flex-col">
                        <img src="SILVER ITEMS - Google Search.jpg" 
                             class="w-full h-56 rounded-xl object-cover mb-4" alt="">
                        <h3 class="text-gray-900 font-medium text-[17px] leading-relaxed line-clamp-2 flex-grow">
                            Silver dinner set – 990 BIS Hallmarked certified
                        </h3>
                        <p class="text-gray-700 mt-2 flex items-center gap-1">⭐⭐⭐⭐✩ (2)</p>
                        <p class="text-[#0F1D3A] mt-2 text-xl font-bold">Rs. 238,091.75</p>
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>






<!-- OUR STORY - UPDATED LAYOUT: 1 Large + Center Logo + 2 Small Images -->
<section class="py-16 md:py-24 bg-white rounded-3xl shadow-xl mx-4 md:mx-8 lg:mx-16 my-20 overflow-hidden">
  <div class="max-w-7xl mx-auto px-6 md:px-12">

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-20 items-center">

      <!-- LEFT SECTION → 3 IMAGES + ROUND LOGO -->
      <div class="relative h-[550px] lg:h-[700px]">

        <!-- Small Left Image -->
        <div class="absolute left-0 top-1/2 -translate-y-1/2 z-10">
          <img src="download (3).jpg"
               class="w-64 h-72 object-cover rounded-3xl shadow-xl border-8 border-white"
               alt="Silver Craft">
        </div>

        <!-- Top Right Image -->
        <div class="absolute top-10 right-0 z-20">
          <img src="SILVERCO SILVER CHATTER.jpg"
               class="w-64 h-72 object-cover rounded-3xl shadow-xl border-8 border-white"
               alt="Handcrafted Silver">
        </div>

        <!-- Bottom Right Image -->
        <div class="absolute bottom-10 right-10 z-20">
          <img src="SILVER ITEMS - Google Search.jpg"
               class="w-60 h-68 object-cover rounded-3xl shadow-xl border-8 border-white"
               alt="Divine Silver">
        </div>

        <!-- CENTER LOGO + BADGE -->
        <div class="absolute inset-0 flex items-center justify-center z-30 pointer-events-none">
          <div class="relative text-center">

            <!-- Round Navy Logo -->
            <div class="w-56 h-56 md:w-64 md:h-64 bg-[#0f172a] rounded-full flex items-center justify-center 
                        shadow-3xl border-8 border-white">
              <span class="text-white text-8xl md:text-9xl font-bold font-playfair tracking-tighter">S</span>
            </div>

            <!-- Gold Badge -->
            <div class="absolute -top-12 left-1/2 -translate-x-1/2 bg-amber-100 text-amber-900 
                        px-10 py-6 md:px-12 md:py-8 rounded-full shadow-xl whitespace-nowrap">
              <p class="text-2xl md:text-3xl font-bold font-playfair leading-tight">Certified</p>
              <p class="text-3xl md:text-4xl font-bold font-playfair leading-tight">Silver Articles</p>
            </div>

          </div>
        </div>

      </div>

      <!-- RIGHT SIDE CONTENT -->
      <div class="space-y-10 lg:pr-8">
        <h2 class="text-5xl md:text-6xl font-bold text-gray-900 font-playfair leading-tight">Our Story</h2>

        <p class="text-lg md:text-xl text-gray-700 leading-relaxed">
          We are a manufacturer and wholesaler of Pure Silver Utensils, Pooja Items, Silver Coins/Bars and 92.5 Sterling Silver Designer Jewellery with semi-precious stones. We have our workshops at <strong>Ahmedabad, Jaipur and Kolkata</strong> from where we source the finest quality of products for you.
        </p>

        <ul class="space-y-6">
          <li class="flex items-center gap-5 text-lg md:text-xl text-gray-800">Quality Products</li>
          <li class="flex items-center gap-5 text-lg md:text-xl text-gray-800">Certificate of Purity</li>
          <li class="flex items-center gap-5 text-lg md:text-xl text-gray-800">Best Prices</li>
          <li class="flex items-center gap-5 text-lg md:text-xl text-gray-800">Free Shipping on Order Above Rs.1990</li>
        </ul>

        <p class="text-lg md:text-xl text-gray-700 leading-relaxed">
          Transparency is our motto and every product that we sell comes with a <strong>"Certificate of Purity"</strong> from a Govt. of India approved testing authority.
        </p>

        <a href="#" class="inline-block text-amber-600 hover:text-amber-700 font-bold text-xl underline underline-offset-8 decoration-2 transition">
          Read More
        </a>
      </div>

    </div>
  </div>
</section>


<!-- FONT AWESOME -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<script src="https://cdn.tailwindcss.com"></script>

<footer class="bg-[#071426] text-gray-300 pt-16 pb-10">
  <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10">

    <!-- ================== COLLECTIONS ================== -->
    <div>
      <h3 class="text-xl font-bold text-white mb-5">Collections</h3>
      <ul class="space-y-3 text-[15px]">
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

    <!-- ================== QUICK LINKS ================== -->
    <div>
      <h3 class="text-xl font-bold text-white mb-5">Quick Links</h3>
      <ul class="space-y-3 text-[15px]">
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

    <!-- ================== GET IN TOUCH ================== -->
    <div>
      <h3 class="text-xl font-bold text-white mb-5">Get in Touch</h3>

      <div class="flex items-start gap-3 mb-3">
        <i class="fa-solid fa-phone text-lg text-white mt-1"></i>
        <div>
          <p>Mobile – Whatsapp:</p>
          <p class="text-white font-semibold text-lg">+91 99249-60202</p>
        </div>
      </div>

      <ul class="space-y-3 text-[15px]">
        <li class="flex gap-2"><i class="fa-solid fa-check text-white mt-1"></i> For International Shipping</li>
        <li class="flex gap-2"><i class="fa-solid fa-check text-white mt-1"></i> For Customization in Products</li>
        <li class="flex gap-2"><i class="fa-solid fa-check text-white mt-1"></i> Free Shipping on Orders Above ₹1990</li>
      </ul>
    </div>

    <!-- ================== NEWSLETTER ================== -->
    <div>
      <h3 class="text-xl font-bold text-white mb-5">Newsletter Sign Up</h3>
      <p class="text-[15px] mb-4">Exclusive offers, promotions, deals and discounts from our store</p>

      <div class="mb-4">
        <input type="email" placeholder="Enter Your Email"
               class="w-full bg-transparent border border-gray-500 px-4 py-3 rounded-lg focus:outline-none focus:border-white">
      </div>

      <button class="bg-[#d1b27f] text-black font-semibold px-6 py-3 rounded-lg hover:bg-[#c39f68]">
        Subscribe
      </button>

      <!-- Social Icons -->
      <h4 class="text-white font-bold mt-10 mb-4">Find Us On</h4>
      <div class="flex items-center gap-4">
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600">
          <i class="fa-brands fa-x-twitter text-xl"></i>
        </a>
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600">
          <i class="fa-brands fa-facebook-f text-xl"></i>
        </a>
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600">
          <i class="fa-brands fa-pinterest text-xl"></i>
        </a>
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600">
          <i class="fa-brands fa-instagram text-xl"></i>
        </a>
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600">
          <i class="fa-brands fa-tumblr text-xl"></i>
        </a>
        <a class="w-12 h-12 bg-gray-700 rounded-full flex items-center justify-center hover:bg-gray-600">
          <i class="fa-brands fa-youtube text-xl"></i>
        </a>
      </div>
    </div>
  </div>

  <!-- ================== BOTTOM STRIP ================== -->
  <div class="border-t border-gray-700 mt-12 pt-6">
    <div class="max-w-7xl mx-auto px-6 flex flex-col lg:flex-row justify-between items-center gap-4">
      <p class="text-gray-400 text-sm">
        © 2025 <span class="text-white font-semibold">Silver Store</span>, All rights reserved.
      </p>

      <!-- Payment Icons -->
      <div class="flex items-center gap-3">
        <img src="https://i.ibb.co/9T7TfZ7/visa.png" class="h-8">
        <img src="https://i.ibb.co/D7vPHLb/mastercard.png" class="h-8">
        <img src="https://i.ibb.co/YWZqyxH/amex.png" class="h-8">
        <img src="https://i.ibb.co/VDfV3yv/discover.png" class="h-8">
      </div>
    </div>
  </div>
</footer>

</body>
</html>