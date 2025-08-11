<?php 
include("db/db.php");

// جلب الإعدادات من جدول settings
$settingsSql = "SELECT * FROM settings WHERE id = 1";
$settingsResult = $conn->query($settingsSql);
$settings = $settingsResult->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>صفحة الترحيب</title>
    <style>
        @font-face {
            font-family: 'CustomFont';
            src: url('fonts/33-B-Fantezy.ttf') format('truetype');
        }

        body {
            margin: 0;
            padding: 0;
            background-color: #1a1a1a;
            color: #ffffff;
            font-family: 'CustomFont', Arial, sans-serif;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 100vh;
            overflow: hidden;
        }

        .logo {
            width: 150px;
            height: auto;
            opacity: 0;
            animation: fadeIn 2s forwards;
        }

        .title {
            font-size: 3rem;
            color: #ff9900;
            margin-top: 20px;
            opacity: 0;
            transform: translateY(50px); /* يبدأ من الأسفل */
        }

        .welcome-message {
            font-size: 2rem;
            margin-top: 10px;
            opacity: 0;
        }

        .buttons {
            margin-top: 30px;
            display: none;
        }

        .buttons button {
            font-size: 1.5rem;
            padding: 10px 20px;
            margin: 0 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .buttons .arabic-btn {
            background-color: #ff9900;
            color: #ffffff;
        }

        .buttons .arabic-btn:hover {
            background-color: #cc7a00;
        }

        .buttons .english-btn {
            background-color: #333;
            color: #ffffff;
        }

        .buttons .english-btn:hover {
            background-color: #555;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <!-- شعار المطعم -->
    <img src="<?php echo $settings['logo']; ?>" alt="شعار المطعم" class="logo" id="logo">

    <!-- اسم المطعم -->
    <div class="title" id="title"><?php echo $settings['title']; ?></div>

    <!-- رسالة الترحيب -->
    <div class="welcome-message" id="welcome-text">مرحبا</div>

    <!-- الأزرار -->
    <div class="buttons" id="buttons">
        <button class="arabic-btn" onclick="goToMenu('ar')">دخول</button>
    </div>

    <script>
        const logo = document.getElementById('logo');
        const title = document.getElementById('title');
        const welcomeText = document.getElementById('welcome-text');
        const buttons = document.getElementById('buttons');
        let isArabic = true;

        // ظهور الشعار أولاً
        setTimeout(() => {
            logo.style.animation = "fadeIn 2s forwards";
        }, 0);

        // ظهور الاسم مع حركة من الأسفل إلى الأعلى بعد 2 ثانية
        setTimeout(() => {
            title.style.animation = "slideUp 1.5s ease-out forwards";
        }, 2000);

        // ظهور رسالة الترحيب بعد 4 ثوانٍ
        setTimeout(() => {
            welcomeText.style.animation = "fadeIn 2s forwards";
            setInterval(() => {
                welcomeText.textContent = isArabic ? 'Hello' : 'مرحبا';
                isArabic = !isArabic;
            }, 2000);
        }, 4000);

        // ظهور الأزرار بعد 6 ثوانٍ
        setTimeout(() => {
            buttons.style.display = 'block';
        }, 6000);

        // التوجيه إلى القائمة عند الضغط على الزر
        function goToMenu(lang) {
            window.location.href = `menu.php?lang=${lang}`;
        }
    </script>
</body>
</html>
