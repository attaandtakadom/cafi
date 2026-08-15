<?php
// تفعيل الإبلاغ عن الأخطاء
error_reporting(E_ALL);
ini_set('display_errors', 1);

// التحقق من وجود ملف الاتصال
if (!file_exists('./include/connection.php')) {
    die('خطأ: ملف الاتصال بقاعدة البيانات غير موجود!');
}

require_once('./include/connection.php');

// جلب إعدادات الموقع
$settings_query = "SELECT * FROM site_settings WHERE id = 1 LIMIT 1";
$settings_result = mysqli_query($conn, $settings_query);

if ($settings_result && mysqli_num_rows($settings_result) > 0) {
    $settings = mysqli_fetch_assoc($settings_result);
    $site_name = htmlspecialchars($settings['site_name'] ?? 'shopping_online');
    $logo_path = htmlspecialchars($settings['logo_path'] ?? 'images/a1.png');
    $phone_number = htmlspecialchars($settings['phone_number'] ?? '0926969264');
    $whatsapp_number = htmlspecialchars($settings['whatsapp'] ?? $phone_number);
} else {
    $site_name = 'shopping_online';
    $logo_path = 'images/a1.jpg';
    $phone_number = '094555555555555';
    $whatsapp_number = $phone_number;
}

// جلب الأقسام والمنتجات
$sections_query = "SELECT s.*, COUNT(p.id) as products_count 
                  FROM section s
                  LEFT JOIN products p ON s.id = p.section_id
                  GROUP BY s.id
                  ORDER BY s.id DESC";
$sections_result = mysqli_query($conn, $sections_query);

// جلب عدد العناصر في السلة
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = count($_SESSION['cart']);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    
    <!--
    <meta property="og:title" content="<?php echo htmlspecialchars($site_name); ?> - متجر إلكتروني">
    <meta property="og:description" content="تسوق الآن من <?php echo htmlspecialchars($site_name); ?> واستمتع بأفضل العروض">
   
   
    <meta property="og:image" content="https://<?php echo $_SERVER['HTTP_HOST']; ?>/<?php echo htmlspecialchars($logo_path); ?>">

   <meta property="og:image" content="https://mol-delivery.infy.uk//images/a10.jpg" />

    <meta property="og:url" content="https://<?php echo $_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']; ?>">    <title><?php echo $site_name; ?></title>
-->
    <!-- HTML Meta Tags -->
<title>متجر متعدد الاقسام</title>



<meta name="description" content="لاصحاب المولات والمحال التجارية">

<!-- Facebook Meta Tags -->
<meta property="og:url" content="https://mol-delivery.infy.uk/">
<meta property="og:type" content="website">
<meta property="og:title" content="متجر متعدد الاقسام">
<meta property="og:description" content="لاصحاب المولات والمحال التجارية">
<meta property="og:image" content="https://mol-delivery.infy.uk/images/a11.jpg">

<!--twitter Meta Tags -->
<meta name="twitter:card" content="summary_large_image">
<meta property="twitter:domain" content="delivery.infy.uk">
<meta property="twitter:url" content="https://www.delivery.infy.uk">
<meta name="twitter:title" content="متجر متعدد الاقسام">
<meta name="twitter:description" content="لاصحاب المولات والمحال التجارية">
<meta name="twitter:image" content="https://mol-delivery.infy.uk/image/a11.jpg">

<!-- Meta Tags Generated via https://www.opengraph.xyz -->
    
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --light-color: #ecf0f1;
            --dark-color: #333;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            /background-color: #f5f5f5;
            color: var(--dark-color);
            padding-top: 80px;
        }
        
        /* القائمة الجانبية */
        .sidebar {
            position: fixed;
            top: 0;
            left: -250px;
            width: 250px;
            height: 100vh;
            background: var(--secondary-color);
            color: white;
            transition: all 0.3s;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar.active {
            left: 0;
        }
        
        .sidebar-header {
            padding: 20px;
            background: rgba(0, 0, 0, 0.1);
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            position: relative;
        }
        
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            border-left: 4px solid transparent;
            transition: all 0.3s;
        }
        
        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background: rgba(255, 255, 255, 0.1);
            border-left: 4px solid var(--primary-color);
        }
        
        .sidebar-menu li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        /* القوائم الفرعية للمنتجات */
        .submenu {
            display: none;
            list-style: none;
            background: rgba(0, 0, 0, 0.2);
            padding-right: 0;
        }
        
        .sidebar-menu li.active .submenu {
            display: block;
        }
        
        .submenu li a {
            padding: 10px 20px 10px 40px !important;
            font-size: 0.9em;
        }
        
        /* زر القائمة للجوال */
        .menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 10px 15px;
            z-index: 1100;
            cursor: pointer;
        }
        
        /* الشعار */
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 900;
        }
        
        .logo h1 {
            font-size: 1.2rem;
            color: var(--secondary-color);
        }
        
        .logo img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
        }
        
        /* أيقونة السلة */
        .cart-icon {
            position: fixed;
            top: 20px;
            right: 80px;
            z-index: 900;
            color: var(--secondary-color);
        }
        
        .cart-icon a {
            color: inherit;
            text-decoration: none;
            font-size: 1.5rem;
        }
        
        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }
        
        /* المحتوى الرئيسي */
        .main-content {
            margin-left: 0;
            padding: 20px;
            transition: all 0.3s;
        }
        
        /* المنتجات المضافة حديثاً */
        .recent-products {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 15px;
            margin-top: 20px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .product-circle {
            width: 100%;
            aspect-ratio: 1/1;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--primary-color);
            transition: transform 0.3s;
            background: white;
        }
        
        .product-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .product-circle:hover {
            transform: scale(1.1);
        }
        
        /* خلفية الهيدر */
        .header-background {
            width: 100%;
            height: 300px;
            background-image: url('https://mol-delivery.infy.uk//include/header.jpg');
            background-size: cover;
            background-position: center;
            margin: 20px 0 30px;
            border-radius: 10px;
            position: relative;
        }
        
        .header-background::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            h
            
            eight: 100%;
            background: rgba(0,0,0,0.3);
            border-radius: 10px;
        }
        
        .header-content {
            position: relative;
            z-index: 2;
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        /* أزرار التواصل */
        .contact-buttons {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin: 20px auto;
            width: 90%;
            max-width: 500px;
        }
        
        .order-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px;
            border-radius: 30px;
            color: white;
            text-decoration: none;
            font-size: 16px;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        .phone-btn {
            background: #3498db;
        }
        
        .whatsapp-btn {
            background: #25D366;
        }
        
        .order-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* التكيف مع الشاشات الصغيرة */
        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
            
            .header-background {
                height: 250px;
            }
            
            .recent-products {
                grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
            }
        }
        
        @media (min-width: 992px) {
            .sidebar {
                left: 0;
            }
            
            .main-content {
                margin-left: 250px;
            }
            
            .contact-buttons {
                flex-direction: row;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- أيقونة السلة -->
    <div class="cart-icon">
        <a href="cart.php">
            <i class="fas fa-shopping-cart"></i>
            <span class="cart-count"><?php echo $cart_count; ?></span>
        </a>
    </div>

    <!-- زر القائمة للجوال -->
    <button class="menu-toggle" id="menuToggle">
        <i class="fas fa-bars"></i> القائمة
    </button
    
    <!-- القائمة الجانبية -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3>قائمة المتجر</h3>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="../index.php"><i class="fas fa-home"></i> الرئيسية</a></li>
            <li><a href="../Admin/admin.php"><i class="fas fa-cog"></i> لوحة التحكم</a></li>
            
            <?php
            if(mysqli_num_rows($sections_result) > 0) {
                while($section = mysqli_fetch_assoc($sections_result)) {
                    // جلب منتجات القسم
                    $products_query = "SELECT * FROM products WHERE section_id = " . $section['id'] . " LIMIT 5";
                    $products_result = mysqli_query($conn, $products_query);
                    
                    echo '<li class="has-submenu">';
                    // استخدام section_id كما في index.php
                    echo '<a href="products.php?section=' . $section['id'] . '">';
                    echo '<i class="fas fa-folder"></i> ' . htmlspecialchars($section['section_name']);
                    echo ' <span class="products-count">(' . $section['products_count'] . ')</span>';
                    echo '</a>';
                    
                    if(mysqli_num_rows($products_result) > 0) {
                        echo '<ul class="submenu">';
                        while($product = mysqli_fetch_assoc($products_result)) {
                            echo '<li>';
                            echo '<a href="details.php?id=' . $product['id'] . '">';
                            echo '<i class="fas fa-chevron-left"></i> ' . htmlspecialchars($product['name']);
                            echo '</a>';
                            echo '</li>';
                        }
                        echo '</ul>';
                    }
                    
                    echo '</li>';
                }
            } else {
                echo '<li><a href="#"><i class="fas fa-exclamation-circle"></i> لا توجد أقسام</a></li>';
            }
            ?>
        </ul>
    </div>

    <!-- الشعار -->
    <div class="logo">
        <h1><?php echo $site_name; ?></h1>
        <img src="../<?php echo $logo_path; ?>" alt="Logo">
    </div>

    <!-- المحتوى الرئيسي -->
    <div class="main-content" id="mainContent">
        <!-- خلفية الهيدر -->
        <div class="header-background">
            <div class="header-content">


                <h2>مرحباً بكم في <?php echo $site_name; ?></h2>
                <p>استمتع بالتسوق السريع والمرن من خلال موقعنا</p>
            </div>
        </div>
        
        <!-- أزرار التواصل -->
        <div class="contact-buttons">
            <a href="tel:<?php echo $phone_number; ?>" class="order-btn phone-btn">
                <i class="fas fa-phone-alt"></i>
                <span>اتصل للطلب الآن</span>
            </a>
            <a href="https://wa.me/<?php echo $whatsapp_number; ?>" class="order-btn whatsapp-btn">
                <i class="fab fa-whatsapp"></i>
                <span>اطلب عبر واتساب</span>
            </a>
        </div>
        
        <!-- المنتجات المضافة حديثاً -->
        <div class="recent-products">
            <h4>المنتجات المضافة حديثاً</h4>
            <?php
            $recent_products = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC LIMIT 5");
            if(mysqli_num_rows($recent_products) > 0) {
                while($product = mysqli_fetch_assoc($recent_products)) {
                    echo '<a href="details.php?id=' . $product['id'] . '" class="product-circle">';
                    echo '<img src="../' . htmlspecialchars($product['image']) . '" alt="' . htmlspecialchars($product['name']) . '">';
                    echo '</a>';
                }
            }
            ?>
        </div>
    </div>

    <script>
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    // فتح/إغلاق القائمة عند النقر على الزر
    menuToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        sidebar.classList.toggle('active');
    });
    
    // إغلاق القائمة عند النقر خارجها
    document.addEventListener('click', function(e) {
        if (!sidebar.contains(e.target) ){
            sidebar.classList.remove('active');
        }
    });
    
    // منع إغلاق القائمة عند النقر على عناصرها
    sidebar.addEventListener('click', function(e) {
        e.stopPropagation();
    });
    
    // إدارة القوائم الفرعية
    const hasSubmenu = document.querySelectorAll('.has-submenu');
    hasSubmenu.forEach(item => {
        item.addEventListener('click', function(e) {
            if (e.target.tagName === 'A' && this.querySelector('.submenu')) {
                e.preventDefault();
                this.classList.toggle('active');
            }
        });
    });
});        </script>
</body>
</html>