<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>فوتر متكامل</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* أنماط محمية ضد التجاوزات */
        #main-footer {
            all: initial;
            font-family: 'Tajawal', sans-serif !important;
            background: linear-gradient(135deg, #2c3e50 0%, #1a1a2e 100%) !important;
            color: white !important;
            padding: 40px 0 20px !important;
            direction: rtl !important;
            width: 100% !important;
            margin-top: 50px !important;
            box-sizing: border-box !important;
        }
        
        #main-footer * {
            all: initial;
            font-family: inherit !important;
            box-sizing: border-box !important;
        }
        
        #main-footer .footer-container {
            max-width: 1200px !important;
            margin: 0 auto !important;
            padding: 0 15px !important;
        }
        
        #main-footer .footer-grid {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)) !important;
            gap: 30px !important;
            margin-bottom: 30px !important;
        }
        
        #main-footer .footer-section h3 {
            color: #4CAF50 !important;
            margin-bottom: 20px !important;
            font-size: 1.4rem !important;
            position: relative !important;
            padding-bottom: 10px !important;
            font-weight: 700 !important;
        }
        
        #main-footer .footer-section h3 span {
            position: absolute !important;
            bottom: 0 !important;
            right: 0 !important;
            width: 50px !important;
            height: 3px !important;
            background: #4CAF50 !important;
        }
        
        #main-footer .footer-section p {
            line-height: 1.8 !important;
            color: #ddd !important;
            font-size: 1rem !important;
        }
        
        #main-footer .footer-section ul {
            list-style: none !important;
            padding: 0 !important;
            line-height: 2.5 !important;
        }
        
        #main-footer .footer-section a {
            color: #ddd !important;
            text-decoration: none !important;
            transition: 0.3s !important;
            font-size: 1rem !important;
        }
        
        #main-footer .footer-section a:hover {
            color: #4CAF50 !important;
            padding-right: 5px !important;
        }
        
        #main-footer .contact-info {
            display: flex !important;
            align-items: center !important;
            margin-top: 15px !important;
        }
        
        #main-footer .contact-info i {
            margin-left: 10px !important;
            color: #4CAF50 !important;
            font-size: 1.1rem !important;
        }
        
        #main-footer .social-icons {
            display: flex !important;
            gap: 15px !important;
            font-size: 1.5rem !important;
            margin-top: 20px !important;
        }
        
        #main-footer .social-icons a {
            color: inherit !important;
            transition: 0.3s !important;
        }
        
        #main-footer .copyright {
            text-align: center !important;
            padding-top: 20px !important;
            margin-top: 30px !important;
            border-top: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #aaa !important;
            font-size: 0.9rem !important;
        }
    </style>
</head>
<body>

    <!-- المحتوى الرئيسي للصفحة هنا -->
    
    <!-- الفوتر -->
    <footer id="main-footer">
        <div class="footer-container">
            <div class="footer-grid">
                <!-- معلومات المتجر -->
                <div class="footer-section">
                    <h3>
                        <span></span>
                        متجرنا الإلكتروني
                    </h3>
                    <p>
                        نسعى لتقديم أفضل المنتجات بجودة عالية وسرعة في التوصيل. 
                        نقدم لعملائنا تجربة تسوق فريدة وسهلة.
                    </p>
                    <div class="contact-info">
                        <i class="fas fa-phone"></i>
                        <a href="tel:+966501234567">+966 50 123 4567</a>
                    </div>
                    <div class="contact-info">
                        <i class="fas fa-envelope"></i>
                        <a href="mailto:info@store.com">info@store.com</a>
                    </div>
                </div>
                
                <!-- روابط سريعة -->
                <div class="footer-section">
                    <h3>
                        <span></span>
                        روابط سريعة
                    </h3>
                    <ul>
                        <li><a href="index.php">الرئيسية</a></li>
                        <li><a href="products.php">المنتجات</a></li>
                        <li><a href="about.php">من نحن</a></li>
                        <li><a href="contact.php">اتصل بنا</a></li>
                        <li><a href="privacy.php">سياسة الخصوصية</a></li>
                    </ul>
                </div>
                
                <!-- وسائل التواصل -->
                <div class="footer-section">
                    <h3>
                        <span></span>
                        تواصل معنا
                    </h3>
                    <p>
                        تابعنا على وسائل التواصل الاجتماعي لمعرفة آخر العروض والمنتجات الجديدة.
                    </p>
                    <div class="social-icons">
                        <a href="https://wa.me/966501234567" target="_blank" title="واتساب">
                            <i class="fab fa-whatsapp" style="color: #25D366 !important;"></i>
                        </a>
                        <a href="https://facebook.com/store" target="_blank" title="فيسبوك">
                            <i class="fab fa-facebook" style="color: #1877F2 !important;"></i>
                        </a>
                        <a href="https://instagram.com/store" target="_blank" title="إنستغرام">
                            <i class="fab fa-instagram" style="color: #E4405F !important;"></i>
                        </a>
                        <a href="https://twitter.com/store" target="_blank" title="تويتر">
                            <i class="fab fa-twitter" style="color: #1DA1F2 !important;"></i>
                        </a>
                        <a href="https://t.me/store" target="_blank" title="تلغرام">
                            <i class="fab fa-telegram" style="color: #0088cc !important;"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- حقوق النشر -->
            <div class="copyright">
                <p>جميع الحقوق محفوظة &copy; <span id="year">2023</span> © متجرنا الإلكتروني</p>
            </div>
        </div>
    </footer>

    <script>
        // تحديث السنة تلقائياً
        document.getElementById('year').textContent = new Date().getFullYear();
    </script>
</body>
</html>