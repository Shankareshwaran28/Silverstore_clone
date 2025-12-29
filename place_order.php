<?php
session_start();
include("Admin/config.php");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

// -----------------------------
// Ensure user is logged in
// -----------------------------
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];

// -----------------------------
// Fetch categories for navbar
// -----------------------------
$categories = [];
$catQuery = $conn->query("SELECT * FROM categories ORDER BY category_id ASC");
if ($catQuery && $catQuery->num_rows > 0) {
    while ($cat = $catQuery->fetch_assoc()) {
        $catId = $cat['category_id'];

        $subQuery = $conn->prepare("SELECT * FROM subcategories WHERE category_id=? ORDER BY subcategory_id ASC");
        $subQuery->bind_param("s", $catId);
        $subQuery->execute();
        $subResult = $subQuery->get_result();

        $subcategories = [];
        while ($sub = $subResult->fetch_assoc()) {
            $subcategories[] = $sub;
        }

        $cat['subcategories'] = $subcategories;
        $categories[] = $cat;
        $subQuery->close();
    }
}

// -----------------------------
// Cart Quantity Badge
// -----------------------------
$cartQtyCount = 0;
$cartCountStmt = $conn->prepare("SELECT SUM(quantity) as total_qty FROM cart WHERE customer_id=?");
$cartCountStmt->bind_param("s", $customer_id);
$cartCountStmt->execute();
$cartCountRow = $cartCountStmt->get_result()->fetch_assoc();
$cartQtyCount = (int)($cartCountRow['total_qty'] ?? 0);
$cartCountStmt->close();

// -----------------------------
// Fetch Customer Email & Name
// -----------------------------
$customer_name = "Customer";
$customer_email = "";

$userQuery = $conn->prepare("SELECT * FROM users WHERE customer_id=? LIMIT 1");
$userQuery->bind_param("s", $customer_id);
$userQuery->execute();
$userResult = $userQuery->get_result();

if ($user = $userResult->fetch_assoc()) {
    $customer_email = $user['email'] ?? $user['user_email'] ?? '';
    $customer_name = $user['full_name'] ?? $user['name'] ?? $user['username'] ?? 'Customer';
}
$userQuery->close();

// -----------------------------
// Fetch Wishlist Count
// -----------------------------
$wishlist_count = 0;
$wishlist_stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlist WHERE customer_id=?");
$wishlist_stmt->bind_param("s", $customer_id);
$wishlist_stmt->execute();
$wishlist_result = $wishlist_stmt->get_result()->fetch_assoc();
$wishlist_count = (int)($wishlist_result['total'] ?? 0);

// -----------------------------
// Handle Order Placement
// -----------------------------
$order_success = false;
$order_id_display = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $address = trim($_POST['address'] ?? '');
    $mobile  = trim($_POST['mobile'] ?? '');
    $payment_type = trim($_POST['payment_type'] ?? '');

    if (empty($address) || empty($mobile)) {
        die("Address and Mobile are required. <a href='checkout.php'>Go back</a>");
    }

    // Fetch cart items with product details
    $cartQuery = $conn->prepare("
        SELECT c.product_id, c.quantity, p.price, p.product_name
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        WHERE c.customer_id=?
    ");
    $cartQuery->bind_param("s", $customer_id);
    $cartQuery->execute();
    $cartResult = $cartQuery->get_result();

    if ($cartResult->num_rows === 0) {
        die("Your cart is empty. <a href='index.php'>Shop Now</a>");
    }

    // Generate Order ID (ORD001 style)
    $lastOrder = $conn->query("SELECT order_id FROM orders ORDER BY id DESC LIMIT 1")->fetch_assoc();
    if ($lastOrder && preg_match('/ORD(\d+)/', $lastOrder['order_id'], $match)) {
        $newNum = (int)$match[1] + 1;
    } else {
        $newNum = 1;
    }
    $order_id = "ORD" . str_pad($newNum, 3, "0", STR_PAD_LEFT);
    $order_id_display = $order_id;

    // Prepare for email
    $items_list = "";
    $total_amount = 0;

    $conn->begin_transaction();

    try {
        // Insert cart items into orders
        $insertStmt = $conn->prepare("
            INSERT INTO orders (order_id, user_id, product_id, quantity, price, address, mobile, payment_type)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        while ($item = $cartResult->fetch_assoc()) {
            $quantity = (int)$item['quantity'];
            $price = (float)$item['price'];
            $line_total = $quantity * $price;
            $total_amount += $line_total;

            $items_list .= htmlspecialchars($item['product_name']) . " (Qty: $quantity) - ₹" . number_format($line_total, 2) . "<br>";

            $insertStmt->bind_param(
                "sssidsss",
                $order_id,
                $customer_id,
                $item['product_id'],
                $quantity,
                $price,
                $address,
                $mobile,
                $payment_type
            );
            $insertStmt->execute();
        }
        $insertStmt->close();

        // Clear cart
        $clearCart = $conn->prepare("DELETE FROM cart WHERE customer_id=?");
        $clearCart->bind_param("s", $customer_id);
        $clearCart->execute();
        $clearCart->close();

        $conn->commit();

        // Send Confirmation Email
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = "smtp.gmail.com";
            $mail->SMTPAuth   = true;
            $mail->Username   = "mrx172025@gmail.com";
            $mail->Password   = "ojmxhovbwllilryj";
            $mail->SMTPSecure = "tls";
            $mail->Port       = 587;

            $mail->setFrom("mrx172025@gmail.com", "SilverStore");
            $mail->addAddress($customer_email, $customer_name);

            $mail->isHTML(true);
            $mail->Subject = "Order Confirmation - $order_id";

            $mail->Body = "
                <h2>Hello $customer_name,</h2>
                <p>Thank you for your order!</p>
                <h3>Your Order <strong>$order_id</strong> has been placed successfully.</h3>
                <h4>Order Details:</h4>
                <p>$items_list</p>
                <p><strong>Total Amount:</strong> ₹" . number_format($total_amount, 2) . "</p>
                <p><strong>Estimated Delivery:</strong> 4–6 Business Days</p>
                <br>
                <p>Warm regards,<br>SilverStore Support</p>
            ";

            $mail->send();
        } catch (Exception $e) {
            error_log("Mailer Error: " . $mail->ErrorInfo);
        }

        $order_success = true;

    } catch (Exception $e) {
        $conn->rollback();
        die("Order failed: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Place Order</title>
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

<!-- HEADER (same as before with Orders icon) -->
<header class="bg-white shadow-sm sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between h-20">
            <a href="/" class="flex items-center">
                <img src="https://silverstore.in/cdn/shop/files/logo_200x.png?v=1613698462" alt="SilverStore" class="h-12 sm:h-14">
            </a>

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

            <div class="hidden lg:flex items-center space-x-6">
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
                        <?= $cartQtyCount ?>
                    </span>
                </a>
            </div>

            <div class="flex items-center gap-4 lg:hidden">
                <a href="orders.php" class="text-gray-700" title="My Orders">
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

    <!-- Mobile Menu (same as before) -->
    <div id="mobile-menu" class="hidden lg:hidden bg-white border-t border-gray-200">
        <!-- ... same mobile menu ... -->
    </div>
</header>

<!-- DESKTOP NAVIGATION (same as before) -->
<nav class="bg-[#0f172a] text-white hidden lg:block">
    <!-- ... same navigation ... -->
</nav>

<!-- MAIN CONTENT -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl sm:text-3xl font-bold mb-8 text-center text-gray-800">Place Your Order</h1>

    <?php if ($order_success): ?>
        <!-- SUCCESS POPUP MESSAGE -->
        <div class="max-w-2xl mx-auto mb-12">
            <div class="bg-green-100 border-l-4 border-green-500 text-green-800 p-6 rounded-lg shadow-lg text-center">
                <div class="flex justify-center mb-4">
                    <i class="fa-solid fa-check-circle text-6xl text-green-600"></i>
                </div>
                <h2 class="text-2xl font-bold mb-3">Order Placed Successfully! 🎉</h2>
                <p class="text-lg mb-2">Thank you for your purchase, <strong><?= htmlspecialchars($customer_name) ?></strong>.</p>
                <p class="text-lg mb-4">Your Order ID: <strong class="text-xl"><?= $order_id_display ?></strong></p>
                <p class="mb-6">A confirmation email has been sent to <strong><?= htmlspecialchars($customer_email) ?></strong>.</p>
                <div class="space-x-4">
                    <a href="orders.php" class="inline-block bg-amber-500 text-white px-8 py-3 rounded-lg hover:bg-amber-600 transition font-medium">
                        View My Orders
                    </a>
                    <a href="index.php" class="inline-block bg-gray-700 text-white px-8 py-3 rounded-lg hover:bg-gray-800 transition font-medium">
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- PLACE ORDER FORM -->
        <div class="max-w-2xl mx-auto">
            <form method="post" class="bg-white p-6 sm:p-8 rounded-2xl shadow-lg space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label class="block mb-2 font-medium text-gray-700">First Name</label>
                        <input type="text" name="first_name" required class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block mb-2 font-medium text-gray-700">Last Name</label>
                        <input type="text" name="last_name" required class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                </div>

                <div>
                    <label class="block mb-2 font-medium text-gray-700">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($customer_email) ?>" required class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block mb-2 font-medium text-gray-700">Phone Number</label>
                    <input type="text" name="mobile" required class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block mb-2 font-medium text-gray-700">Address</label>
                    <textarea name="address" rows="4" required class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-amber-500"></textarea>
                </div>

                <div>
                    <label class="block mb-2 font-medium text-gray-700">Payment Type</label>
                    <select name="payment_type" required class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="">Select Payment Type</option>
                        <option value="Cash on Delivery">Cash on Delivery</option>
                        <option value="Online Payment">Online Payment</option>
                    </select>
                </div>

                <div class="text-center">
                    <button type="submit" class="bg-amber-500 text-white px-8 py-4 rounded-lg hover:bg-amber-600 transition font-medium text-lg">
                        Place Order
                    </button>
                </div>
            </form>
        </div>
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