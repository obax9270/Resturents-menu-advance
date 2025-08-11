<?php
include("db/db.php");
session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = uniqid(); // إنشاء معرف فريد للمستخدم إذا لم يكن موجودًا
}
$user_id = $_SESSION['user_id'];
$tabel_number = $_SESSION['tabel_number'];


// جلب الإعدادات من جدول settings
$settingsSql = "SELECT * FROM settings WHERE id = 1";
$settingsResult = $conn->query($settingsSql);
$settings = $settingsResult->fetch_assoc();

// جلب جميع التصنيفات من جدول "category"
$currentDay = strtolower(substr(date('D'), 0, 3)); // اليوم الحالي مختصر
$sql = "SELECT * FROM category";
$result = $conn->query($sql);

$categories = [];
$default_category_name = null; // لتحديد اسم أول صنف بشكل افتراضي

// تخزين التصنيفات في مصفوفة مع تطبيق الفلترة
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $available_days = strtolower($row['available_days']);
        if (empty($available_days) || $available_days === 'every_days' || strpos($available_days, $currentDay) !== false) {
            $categories[] = $row;
        }
    }
    // تعيين اسم أول صنف كافتراضي
    if (!empty($categories)) {
        $default_category_name = $categories[0]['name'];
    }
}

// التحقق مما إذا تم اختيار صنف
$dishes = [];

// التحقق من وجود اسم صنف في الرابط
if (isset($_GET['category_name'])) {
    // جلب اسم الصنف من الرابط
    $category_name = $conn->real_escape_string($_GET['category_name']);
} else {
    // إذا لم يتم تحديد صنف، استخدم اسم أول صنف كافتراضي
    $category_name = $default_category_name;
}

// استعلام لجلب الأطباق بناءً على اسم الصنف
$dish_sql = "SELECT * FROM dishes WHERE category = '$category_name'";
$dish_result = $conn->query($dish_sql);

// تخزين الأطباق في مصفوفة
if ($dish_result->num_rows > 0) {
    while ($row = $dish_result->fetch_assoc()) {
		
		 // تحديد السعر بناءً على شروط service وtabel_number
        if ($settings['service'] == 1) {
            if ($tabel_number == 0) {
                $row['calculated_price'] = $row['price']; // السعر الافتراضي
            } else {
                $row['calculated_price'] = $row['tabel_price']; // سعر الطاولة
            }
        } else {
            $row['calculated_price'] = $row['price']; // السعر الافتراضي
        }
		
		
		
        $dishes[] = $row;
    }
}



// جلب الفاتورة الخاصة بالمستخدم
$billSql = "SELECT id FROM bill WHERE user_id = '$user_id' ORDER BY id DESC LIMIT 1";
$billResult = $conn->query($billSql);

$billItems = []; // مصفوفة لتخزين عناصر الفاتورة

if ($billResult->num_rows > 0) {
    $bill = $billResult->fetch_assoc();
    $billId = $bill['id'];

    // جلب عناصر الفاتورة من جدول bill_items
    $itemsSql = "SELECT * FROM bill_items WHERE bill_id = '$billId' and user_id='$user_id'";
    $itemsResult = $conn->query($itemsSql);

    if ($itemsResult->num_rows > 0) {
        while ($row = $itemsResult->fetch_assoc()) {
            $billItems[] = $row;
        }
    }
} else {
    $billId = null; // لا توجد فاتورة حالية
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Page</title>
    <style>
        /* إعدادات عامة */
        body {
          margin: 0px; 
            font-family: 'Arial', sans-serif;
            background-color: <?php echo $settings['theam'] === 'dark' ? '#1a1a1a' : '#ffffff'; ?>;
            color: <?php echo $settings['theam'] === 'dark' ? '#ffffff' : '#000000'; ?>;
        }

        /* الشريط العلوي */
          .header {
            text-align: center;
            padding: 20px 20px;
            background-color: <?php echo $settings['theam'] === 'dark' ? '#222' : '#f4f4f4'; ?>;
            border-bottom: 1px solid #444;
        }

        .header img {
            width: 120px;
            height: auto;
            margin-bottom: 10px;
        }

        .header h1 {
            font-size: 25px;
            font-family: 'Times New Roman', serif;
            color: <?php echo $settings['theam'] === 'dark' ? '#ff9900' : '#333'; ?>;
        }

        .header p {
            font-size: 1rem;
            margin-top: 5px;
            color: <?php echo $settings['theam'] === 'dark' ? '#ccc' : '#555'; ?>;
        }

        /* التصنيفات */
      /* قسم التصنيفات */
.categories {
    display: flex; /* تخطيط مرن للعناصر */
    flex-wrap: nowrap; /* منع التفاف العناصر */
    overflow-x: auto; /* التمرير الأفقي */
    scrollbar-width: thin; /* تخصيص عرض شريط التمرير (لمتصفحات تدعمه) */
    padding: 10px;
    gap: 15px;
    background-color: #1a1a1a;
    border-bottom: 1px solid #444;
}

/* تخصيص شريط التمرير */
.categories::-webkit-scrollbar {
    height: 8px; /* ارتفاع شريط التمرير */
}

.categories::-webkit-scrollbar-thumb {
    background-color: #ff9900; /* لون شريط التمرير */
    border-radius: 4px;
}

.categories::-webkit-scrollbar-track {
    background-color: #333; /* خلفية المسار */
}

/* بطاقات التصنيفات */
.category-card {
    background-color: #333;
    color: #fff;
    text-align: center;
    padding: 10px;
    border-radius: 8px;
    min-width: 100px; /* عرض البطاقة */
    flex-shrink: 0; /* منع تغيير حجم البطاقة */
    cursor: pointer;
    transition: all 0.3s ease;
}

.category-card img {
    width: 100px;
    height: 100px;
    margin-bottom: 10px;
}
		
		.category-card a {
  text-decoration: none;
			color: #FFFFFF;
}

.category-card:hover {
    background-color: #ff9900; /* لون عند التمرير */
    color: #000;
}


        /* تخطيط الصفحة الرئيسية */
     .main-container {
		
    display: flex;
    gap: 20px;
    flex-wrap: wrap; /* للسماح بتغيير المواقع في الشاشات الصغيرة */
}
        /* قائمة الأطباق */
        .menu {
            flex: 3; /* حجم أكبر للأطباق */
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); /* مربعات كبيرة */
            gap: 20px;
        }

        .menu-item {
            background-color: #333; /* لون داكن */
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            text-align: center;
        }

        .menu-item img {
            width: 100%;
            height: 200px; /* صور أكبر */
            object-fit: cover;
        }

        .menu-item h3 {
            font-size: 1.5rem; /* نص أكبر */
            margin: 10px 0;
            color: #ff9900; /* لون النص */
        }

        .menu-item p {
            font-size: 1.2rem;
            margin: 0;
            color: #ccc; /* النص رمادي */
        }

        .menu-item .price {
            font-size: 1.2rem;
            font-weight: bold;
            margin: 10px 0;
            color: #fff; /* النص أبيض */
        }

        .menu-item button {
            padding: 10px 20px;
            background-color: #ff9900; /* لون نشط */
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 10px;
        }

        /* الفاتورة */
.bill {
    /* تثبيت الفاتورة */
    bottom: 0; /* جعلها في أسفل الصفحة */
    left: 0; /* محاذاتها إلى اليسار */
    width: 100%; /* تغطي عرض الصفحة بالكامل */
    background-color: #333; /* لون داكن */
    color: #fff; /* لون النص */
    padding: 20px;
    box-shadow: 0 -2px 4px rgba(0, 0, 0, 0.3); /* ظل أعلى */
    z-index: 1000; /* للتأكد من أنها فوق المحتوى */
}

        .bill h2 {
            font-size: 1.5rem; /* نص كبير */
            margin-bottom: 20px;
            color: #ff9900; /* النص */
        }

        .bill-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            color: #ccc; /* النص رمادي */
        }

        .bill-item span {
            font-size: 1.2rem; /* حجم أكبر */
        }

        .total {
            font-size: 1.5rem; /* نص كبير */
            font-weight: bold;
            margin-top: 20px;
            color: #fff; /* النص أبيض */
        }

        .payment-method {
            margin-top: 20px;
        }

        .payment-method button {
            padding: 10px 20px;
            width: 100%;
            margin-top: 10px;
            background-color: #ff9900; /* لون نشط */
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
		
		
				/* أزرار التمرير */
.scroll-button {
    position: fixed;
    bottom: 20px; /* قريب من أسفل الشاشة */
    z-index: 1000; /* فوق باقي العناصر */
    padding: 10px 15px;
    border: none;
    background-color: #ff9900; /* لون الزر */
    color: #fff;
    font-size: 1rem;
    border-radius: 5px;
    cursor: pointer;
    display: none; /* الإخفاء الافتراضي */
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

/* الزر على اليمين */
.scroll-button.right {
    right: 20px; /* مكانه على اليمين */
}

/* الزر على اليسار */
.scroll-button.left {
    left: 20px; /* مكانه على اليسار */
}
		
		
		
		
/* خلفية المودال */
#modal {
    display: none; /* مخفي افتراضيًا */
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8); /* خلفية شفافة داكنة */
    z-index: 1000;
    display: flex; /* لتمركز المحتوى */
    align-items: center;
    justify-content: center;
}

/* محتوى المودال */
.modal-content {
    background: #222; /* لون داكن للمحتوى */
    color: #fff; /* النص باللون الأبيض */
    padding: 30px;
    border-radius: 10px;
    width: 90%;
    max-width: 400px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
    text-align: center;
}

/* عنوان المودال */
.modal-content h2 {
    font-size: 24px;
    margin-bottom: 20px;
    color: #ff9900; /* لون مميز */
}

/* حقول الإدخال */
.modal-content input,
.modal-content textarea {
    width: 100%;
    padding: 10px;
    margin: 10px 0;
    border: 1px solid #444;
    border-radius: 5px;
    background: #333;
    color: #fff;
    font-size: 16px;
}

/* أزرار المودال */
.modal-buttons {
    margin-top: 20px;
}

.btn-confirm {
    background: #ff9900; /* لون برتقالي */
    color: #fff;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
    margin-right: 10px;
}

.btn-confirm:hover {
    background: #ff7700; /* لون أغمق عند التمرير */
}

.btn-close {
    background: #555; /* لون داكن للإغلاق */
    color: #fff;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
}

.btn-close:hover {
    background: #777; /* لون أفتح عند التمرير */
}
		
		
		
		
.quantity-container {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px; /* المسافة بين الأزرار وحقل الإدخال */
    margin: 10px 0;
}

.quantity-container button {
    background-color: #ff9900; /* اللون الأساسي */
    color: #fff; /* لون النص */
    border: none;
    border-radius: 5px; /* زوايا دائرية */
    width: 40px;
    height: 40px;
    font-size: 1.2rem; /* حجم النص */
    font-weight: bold;
    cursor: pointer;
    transition: background-color 0.3s ease;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3); /* ظل خفيف */
}

.quantity-container button:hover {
    background-color: #ff7700; /* لون عند التمرير */
}

.quantity-container input {
    width: 60px;
    height: 40px;
    text-align: center;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 1.2rem; /* حجم النص */
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); /* ظل خفيف */
}


	.bill-item button {
    background-color: #ff4d4d; /* لون أحمر للأزرار */
    color: #fff; /* لون النص */
    border: none;
    border-radius: 5px; /* زوايا دائرية */
    padding: 10px 15px; /* مسافات داخلية */
    margin-left: 10px; /* مسافة بين الأزرار */
    font-size: 0.9rem; /* حجم النص */
    font-weight: bold; /* نص عريض */
    cursor: pointer; /* مؤشر يشير إلى أن العنصر قابل للنقر */
    transition: all 0.3s ease; /* تأثير الانتقال */
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2); /* ظل خفيف */
}

.bill-item button:hover {
    background-color: #ff3333; /* لون أحمر داكن عند التمرير */
    transform: scale(1.05); /* تكبير الزر قليلاً */
}

.bill-item button:active {
    background-color: #cc0000; /* لون أحمر غامق عند النقر */
    transform: scale(0.95); /* تصغير الزر قليلاً */
}

.delete-all-from-bill {
    background-color: #ff9900; /* لون برتقالي للأزرار "حذف الكل" */
}

.delete-all-from-bill:hover {
    background-color: #e68a00; /* لون برتقالي داكن عند التمرير */
}

.delete-all-from-bill:active {
    background-color: #cc7a00; /* لون غامق عند النقر */
}
		
		
		
		.button-container {
    display: flex; /* استخدام Flexbox */
    align-items: center; /* محاذاة العناصر عموديًا */
    justify-content: center; /* محاذاة العناصر أفقيًا */
    gap: 10px; /* إضافة مسافة بين الزرين */
}

.quantity-button {
    background-color: #ff4d4d; /* اللون الأساسي */
    color: #fff; /* لون النص */
    border: none; /* إزالة الإطار */
    border-radius: 5px; /* زوايا دائرية */
    width: 50px; /* عرض الزر */
    height: 50px; /* ارتفاع الزر */
    font-size: 1.5rem; /* حجم النص */
    font-weight: bold; /* نص عريض */
    cursor: pointer; /* مؤشر يشير إلى قابلية النقر */
    transition: transform 0.2s ease; /* تأثير عند الضغط */
}

.quantity-button:hover {
    transform: scale(1.1); /* تكبير عند التمرير */
}

.quantity-button:active {
    transform: scale(0.9); /* تصغير عند النقر */
}


		
		@media screen and (max-width: 768px) {
     .bill {
        padding: 15px; /* تقليل الحواف */
    }

    .menu {
        width: 100%; /* قائمة الأطباق تأخذ عرض الشاشة بالكامل */
    }
			
	 .scroll-button {
        display: none; /* إخفاء افتراضي */
    }

    /* عرض الأزرار فقط عند الشاشات الصغيرة */
    .scroll-button.visible {
        display: block;
    }
			
			  .main-container {
       /* تقليل المسافة على الشاشات الصغيرة */
    }
			
			
			  .header img {
        margin-top: -40px;
        }
			
			
			
			  .header h1 {
             margin-top: -25px;
        }
        }
			
			
}
		
		
		
		
		

		

		
		
    </style>
	
</head>
<body>
	<!-- زر النزول إلى الفاتورة -->
<!-- زر النزول إلى الفاتورة -->
<button id="scroll-to-bill" class="scroll-button right">الفاتورة</button>

<!-- زر الصعود إلى الأعلى -->
<button id="scroll-to-top" class="scroll-button left">الأعلى</button>


     <div class="header">
        <img src="<?php echo $settings['logo']; ?>" alt="Restaurant Logo">
       <h1><?php echo $settings['title']; ?></h1>

        <p><?php echo $settings['message']; ?></p>
    </div>

    <!-- التصنيفات -->
	

<h2  style="text-align: center; margin-top: 20px; color: #ff9900;">الأصناف</h2>
<div class="categories">
    <?php foreach ($categories as $category): ?>
        <div class="category-card">
            <a href="?category_name=<?php echo urlencode($category['name']); ?>">
                <img src="<?php echo $category['photo']; ?>" alt="<?php echo $category['name']; ?>">
                <p><?php echo $category['name']; ?></p>
            </a>
        </div>
    <?php endforeach; ?>
</div>




 <h2  style="text-align: center; margin-top: 40px; color: #ff9900;">الأطباق</h2>
   <div class="main-container">
        <!-- قائمة الأطباق -->
	  
<div class="menu">
    <?php if (!empty($dishes)): ?>
        <?php foreach ($dishes as $dish): ?>
        <div class="menu-item">
            <img src="<?php echo $dish['photo']; ?>" alt="<?php echo $dish['name']; ?>">
            <h3><?php echo $dish['name']; ?></h3>

            <!-- أزرار اختيار الحجم -->
            <div class="size-buttons" data-dish-id="<?php echo $dish['id']; ?>">
                <?php if (!empty($dish['big']) && $dish['big'] != "0"): ?>
                    <button class="size-btn" data-price="<?php echo $dish['big']; ?>">كبير</button>
                <?php endif; ?>
                <?php if (!empty($dish['medium']) && $dish['medium'] != "0"): ?>
                    <button class="size-btn" data-price="<?php echo $dish['medium']; ?>">وسط</button>
                <?php endif; ?>
                <?php if (!empty($dish['small']) && $dish['small'] != "0"): ?>
                    <button class="size-btn" data-price="<?php echo $dish['small']; ?>">صغير</button>
                <?php endif; ?>
            </div>

            <!-- السعر الافتراضي -->
            <p class="price" data-default-price="<?php echo $dish['calculated_price']; ?>">
                <?php echo $dish['calculated_price']; ?> ₪
            </p>
            
            <p class="description"><?php echo $dish['details']; ?></p>

            <div class="quantity-container">
                <button class="decrease-quantity">-</button>
                <input type="number" class="quantity-input" value="1" min="1" />
                <button class="increase-quantity">+</button>
            </div>

            <?php if ($dish['available'] == 1): ?>
                <button class="add-to-bill" 
                    data-dish-name="<?php echo $dish['name']; ?>" 
                    data-category-name="<?php echo $dish['category']; ?>" 
                    data-price="<?php echo $dish['calculated_price']; ?>"
                    data-tabel-number="<?php echo $tabel_number; ?>" 
                >
                    أضف إلى الفاتورة
                </button>
            <?php else: ?>
                <p style="color: red; font-weight: bold;">المنتج غير متوفر حالياً</p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>لا توجد أطباق متاحة لهذا الصنف.</p>
    <?php endif; ?>
</div>





        <!-- الفاتورة -->
	   
<div class="bill" style="background-color: #333; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3); height: fit-content;" id="bill">
    <h2 style="color: #ff9900;">الفاتورة</h2>
    <?php if (!empty($billItems)): ?>
        <?php 
        // ترتيب العناصر لتجنب التكرار
        $uniqueItems = [];
        foreach ($billItems as $item) {
            $dishName = $item['dish_name'];
            if (isset($uniqueItems[$dishName])) {
                // إذا كان العنصر موجودًا، يتم جمع السعر
                $uniqueItems[$dishName]['quantity'] += 1; // زيادة الكمية
                $uniqueItems[$dishName]['price'] += $item['price']; // جمع السعر
                $uniqueItems[$dishName]['ids'][] = $item['id']; // إضافة المزيد من المعرفات
            } else {
                // إذا كان العنصر غير موجود، يتم إضافته
                $uniqueItems[$dishName] = [
                    'dish_name' => $dishName,
                    'price' => $item['price'],
                    'quantity' => 1,
                    'ids' => [$item['id']] // تخزين المعرفات في مصفوفة
                ];
            }
        }
        ?>
        <?php foreach ($uniqueItems as $item): ?>
            <div class="bill-item">
                <span><?php echo $item['dish_name']; ?> (x<span class="quantity-display"><?php echo $item['quantity']; ?></span>)</span>
                <span><?php echo number_format($item['price'], 2); ?> ₪</span>
                
         <!-- استمارة لزيادة الكمية -->
				<div class="button-container">
    <form method="POST" action="update_quantitys.php#bill" style="display: inline;">
        <input type="hidden" name="dish_id" value="<?php echo $item['ids'][0]; ?>">
        <input type="hidden" name="action" value="increase">
        <button class="quantity-button" type="submit">+</button>
    </form>

    <!-- استمارة لتقليل الكمية -->
    <form method="POST" action="update_quantitys.php#bill" style="display: inline;">
        <input type="hidden" name="dish_id" value="<?php echo $item['ids'][0]; ?>">
        <input type="hidden" name="action" value="decrease">
        <button class="quantity-button" type="submit" <?php echo $item['quantity'] <= 1 ? 'disabled' : ''; ?>>-</button>
    </form>
</div>
                <!-- زر حذف الكل -->
                <button class="delete-all-from-bill" data-bill-item-ids="<?php echo implode(',', $item['ids']); ?>">حذف الكل</button>
            </div>
        <?php endforeach; ?>
        <div class="total">
            الإجمالي:
            <?php
            $total = array_sum(array_column($uniqueItems, 'price'));
            echo number_format($total, 2) . " ₪";
            ?>
        </div>
    <?php else: ?>
        <p>لا توجد عناصر في الفاتورة.</p>
    <?php endif; ?>
    <div class="payment-method">
         <button id="finish-order">إنهاء الطلب</button>
    </div>
</div>



    </div>
	
<!-- نموذج الطلب -->
<form id="order-form" action="complete_order.php" method="POST">
    <input type="hidden" name="bill_id" value="123"> <!-- قم بإرسال bill_id الديناميكي -->
    <input type="hidden" id="table-number" value="0"> <!-- رقم الطاولة -->
   
</form>

<!-- الـ Modal -->
 <!-- Modal -->
<!-- المودال -->
<div id="modal" style="display: none;">
    <div class="modal-content">
        <h2>أدخل بيانات الطلب</h2>
        <form id="modal-form">
            <label for="name">الاسم:</label>
            <input type="text" id="name" placeholder="أدخل اسمك" required>
            
            <label for="phone">رقم الهاتف:</label>
            <input type="text" id="phone" placeholder="أدخل رقم الهاتف" required>
            
            <label for="address">العنوان:</label>
            <div style="display: flex; align-items: center;">
                <textarea id="address" placeholder="أدخل العنوان الكامل" required style="flex: 1; margin-right: 10px;"></textarea>
                <button type="button" id="get-location" class="btn-get-location">📍</button>
            </div>
            
            <div class="modal-buttons">
                <button type="submit" class="btn-confirm">تأكيد الطلب</button>
                <button type="button" id="close-modal" class="btn-close">إغلاق</button>
            </div>
        </form>
    </div>
</div>





	<script>
		
		
		
		
		document.querySelectorAll(".delete-all-from-bill").forEach(button => {
    button.addEventListener("click", () => {
        const billItemIds = button.getAttribute("data-bill-item-ids").split(',');

        if (!confirm("هل أنت متأكد أنك تريد حذف جميع الأطباق من هذا النوع؟")) {
            return; // إذا رفض المستخدم التأكيد
        }

        fetch("delete_all_from_bill.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                bill_item_ids: billItemIds
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert("تم حذف جميع الأطباق من هذا النوع بنجاح!");
                window.location.reload(); // إعادة تحميل الصفحة لتحديث الفاتورة
            } else {
                alert("حدث خطأ أثناء حذف الأطباق: " + data.message);
            }
        })
        .catch(error => {
            console.error("خطأ أثناء الإرسال:", error);
            alert("حدث خطأ أثناء الاتصال بالسيرفر.");
        });
    });
});

		
		
		
		
		
		
		const categoriesContainer = document.querySelector(".categories");

let isDragging = false;
let startX;
let scrollLeft;

categoriesContainer.addEventListener("mousedown", (e) => {
    isDragging = true;
    startX = e.pageX - categoriesContainer.offsetLeft;
    scrollLeft = categoriesContainer.scrollLeft;
});

categoriesContainer.addEventListener("mouseleave", () => {
    isDragging = false;
});

categoriesContainer.addEventListener("mouseup", () => {
    isDragging = false;
});

categoriesContainer.addEventListener("mousemove", (e) => {
    if (!isDragging) return;
    e.preventDefault();
    const x = e.pageX - categoriesContainer.offsetLeft;
    const walk = (x - startX) * 2; // التحكم بسرعة السحب
    categoriesContainer.scrollLeft = scrollLeft - walk;
});

		
		
		
	document.querySelectorAll(".delete-from-bill").forEach(button => {
    button.addEventListener("click", () => {
        const billItemId = button.getAttribute("data-bill-item-id");

        if (!confirm("هل أنت متأكد أنك تريد حذف هذا الطبق؟")) {
            return; // إذا رفض المستخدم التأكيد
        }

        fetch("delete_from_bill.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                bill_item_id: billItemId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert("تم حذف الطبق بنجاح!");
                window.location.reload(); // إعادة تحميل الصفحة لتحديث الفاتورة
            } else {
                alert("حدث خطأ أثناء حذف الطبق: " + data.message);
            }
        })
        .catch(error => {
            console.error("خطأ أثناء الإرسال:", error);
            alert("حدث خطأ أثناء الاتصال بالسيرفر.");
        });
    });
});
	
		
		
		
		
		
	
	// عناصر الأزرار
const scrollToBillButton = document.getElementById("scroll-to-bill");
const scrollToTopButton = document.getElementById("scroll-to-top");

// عناصر الفاتورة وقسم الأطباق
const billSection = document.querySelector(".bill");

// إضافة أحداث التمرير
window.addEventListener("scroll", () => {
    const scrollPosition = window.scrollY;
    const windowHeight = window.innerHeight;
    const documentHeight = document.documentElement.scrollHeight;

    // إظهار زر النزول إلى الفاتورة إذا كنا في الأعلى
    if (scrollPosition < 100) {
        scrollToBillButton.style.display = "block";
        scrollToTopButton.style.display = "none"; // إخفاء زر الأعلى
    } 
    // إظهار زر العودة إلى الأعلى إذا كنا في الأسفل
    else if (scrollPosition + windowHeight >= documentHeight - 100) {
        scrollToBillButton.style.display = "none";
        scrollToTopButton.style.display = "block"; // إظهار زر الأعلى
    } 
    // في حالة وسط الصفحة
    else {
        scrollToBillButton.style.display = "block";
        scrollToTopButton.style.display = "block";
    }
});

// وظيفة النزول إلى الفاتورة
scrollToBillButton.addEventListener("click", () => {
    billSection.scrollIntoView({ behavior: "smooth" });
});

// وظيفة الصعود إلى الأعلى
scrollToTopButton.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
});
		
		
	
		
		
		
		
/*		
	
document.querySelectorAll(".add-to-bill").forEach(button => {
    button.addEventListener("click", () => {
        const dishName = button.getAttribute("data-dish-name");
        const categoryName = button.getAttribute("data-category-name");
        const price = button.getAttribute("data-price");
        const tableNumber = button.getAttribute("data-tabel-number"); // إضافة رقم الطاولة

        // إرسال البيانات إلى السيرفر باستخدام AJAX
        fetch("add_to_bill.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                dish_name: dishName,
                category_name: categoryName,
                price: price,
                table_number: tableNumber // إرسال رقم الطاولة
            })
        });
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert("تمت إضافة الطبق إلى الفاتورة بنجاح!");
				window.location.reload(); 
            } else {
                alert("حدث خطأ أثناء إضافة الطبق إلى الفاتورة.");
               
            }
        });
    });
});

	
		*/
		
		
		
		
		
		document.querySelectorAll(".quantity-container").forEach(container => {
    const decreaseButton = container.querySelector(".decrease-quantity");
    const increaseButton = container.querySelector(".increase-quantity");
    const quantityInput = container.querySelector(".quantity-input");

    decreaseButton.addEventListener("click", () => {
        let currentValue = parseInt(quantityInput.value, 10) || 1;
        if (currentValue > 1) {
            quantityInput.value = currentValue - 1;
        }
    });

    increaseButton.addEventListener("click", () => {
        let currentValue = parseInt(quantityInput.value, 10) || 1;
        quantityInput.value = currentValue + 1;
    });
});

	
		
		
	document.querySelectorAll(".add-to-bill").forEach(button => {
    button.addEventListener("click", () => {
        const dishName = button.getAttribute("data-dish-name");
        const categoryName = button.getAttribute("data-category-name");
        const defaultPrice = button.getAttribute("data-price"); // السعر الافتراضي
        const tableNumber = button.getAttribute("data-tabel-number");

        // البحث عن الحجم المختار
        const sizeButtons = button.parentElement.querySelectorAll(".size-btn");
        let selectedSize = ""; // إذا لم يتم اختيار حجم، يبقى فارغاً
        let selectedPrice = defaultPrice; // استخدم السعر الافتراضي كخيار مبدئي

        sizeButtons.forEach(sizeButton => {
            if (sizeButton.style.backgroundColor === "rgb(255, 204, 0)") { // اللون الذهبي عند التحديد
                selectedPrice = sizeButton.getAttribute("data-price");
                selectedSize = sizeButton.textContent.trim(); // الحصول على اسم الحجم المختار
            }
        });

        // التحقق مما إذا كان المستخدم قد اختار حجمًا قبل إدخال الطبق
        if (sizeButtons.length > 0 && selectedSize === "") {
            alert("يرجى اختيار الحجم قبل إضافة الطبق إلى الفاتورة.");
            return; // إيقاف العملية
        }

        // تعديل اسم الطبق ليحتوي على الحجم بين قوسين
        const finalDishName = selectedSize ? `${dishName} (${selectedSize})` : dishName;

        // تكرار الإرسال بناءً على العدد
        const quantityInput = button.parentElement.querySelector(".quantity-input");
        const quantity = parseInt(quantityInput.value, 10);

        if (quantity <= 0 || isNaN(quantity)) {
            alert("يرجى تحديد كمية صحيحة.");
            return;
        }

        let promises = [];
        for (let i = 0; i < quantity; i++) {
            promises.push(
                fetch("add_to_bill.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({
                        dish_name: finalDishName, // إرسال الاسم مرفقًا بالحجم
                        category_name: categoryName,
                        price: selectedPrice,
                        table_number: tableNumber
                    })
                }).then(response => response.json())
            );
        }

        Promise.all(promises)
            .then(results => {
                if (results.every(res => res.success)) {
                    alert("تمت إضافة الأطباق إلى الفاتورة بنجاح!");
                    window.location.reload();
                } else {
                    alert("حدث خطأ أثناء إضافة الأطباق إلى الفاتورة.");
                }
            })
            .catch(error => {
                console.error("خطأ أثناء الإرسال:", error);
                alert("حدث خطأ أثناء الاتصال بالسيرفر.");
            });
    });
});

		
		
		
		
		
			
		
		
		
		
		
		
		
		
		
// عناصر المودال والأزرار
const finishOrderButton = document.getElementById("finish-order");
const modal = document.getElementById("modal");
const closeModalButton = document.getElementById("close-modal");
const orderForm = document.getElementById("modal-form");
const tableNumber = <?php echo $tabel_number; ?>; // رقم الطاولة من PHP
const billId = <?php echo $billId; ?>;  
const billItemsCount = <?php echo count($billItems); ?>;
// عرض المودال أو إرسال الطلب مباشرة بناءً على رقم الطاولة
finishOrderButton.addEventListener("click", () => {
	
	   if (billItemsCount === 0) {
        // إذا لم يكن هناك أطباق في الفاتورة
        alert("ضع طبق واحدًا على الأقل في الفاتورة قبل إنهاء الطلب.");
        return; // منع تنفيذ أي إجراء آخر
    }
	
	  // عرض رسالة تأكيد
    const userConfirmed = confirm("هل أنت متأكد أنك تريد إنهاء الطلب؟");
    if (!userConfirmed) {
        return; // إذا رفض المستخدم التأكيد، لا يتم متابعة العملية
    }
    if (tableNumber === 0) {
        // عرض المودال إذا كان رقم الطاولة صفرًا
        modal.style.display = "flex";
    } else {
        // إرسال الطلب مباشرة إذا كان رقم الطاولة ليس صفرًا
        fetch("complete_order.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                bill_id: billId,
                table_number: tableNumber,
                name: "", // لا يتم إرسال بيانات المودال
                phone: "", // لا يتم إرسال بيانات المودال
                address: "", // لا يتم إرسال بيانات المودال
            }),
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    alert("تم إكمال الطلب بنجاح!");
                    window.location.href = `thank_you.php?bill_id=${billId}`;
                } else {
                    alert("حدث خطأ أثناء إكمال الطلب.");
                }
            })
            .catch((error) => {
                console.error("خطأ أثناء الإرسال:", error);
            });
    }
});

// إغلاق المودال عند النقر على زر "إغلاق"
closeModalButton.addEventListener("click", () => {
    modal.style.display = "none"; // إخفاء المودال
});

// إرسال الطلب من خلال المودال
orderForm.addEventListener("submit", (e) => {
    e.preventDefault();

    const name = document.getElementById("name").value;
    const phone = document.getElementById("phone").value;
    const address = document.getElementById("address").value;

    fetch("complete_order.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            bill_id: billId,
            table_number: tableNumber,
            name,
            phone,
            address,
        }),
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                alert("تم إكمال الطلب بنجاح!");
                modal.style.display = "none";
                window.location.href = `thank_you.php?bill_id=${billId}`;
            } else {
                alert("حدث خطأ أثناء إكمال الطلب.");
            }
        })
        .catch((error) => {
            console.error("خطأ أثناء الإرسال:", error);
        });
});


		
		
		
		
		
	
		
		
		
		
		

const getLocationButton = document.getElementById("get-location");
const addressField = document.getElementById("address");

getLocationButton.addEventListener("click", () => {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                const latitude = position.coords.latitude;
                const longitude = position.coords.longitude;

                // استخدام API خارجية لتحويل الإحداثيات إلى عنوان
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}`)
                    .then((response) => response.json())
                    .then((data) => {
                        if (data && data.display_name) {
                            // دمج العنوان الكامل مع الإحداثيات
                            addressField.value = `${data.display_name} (الإحداثيات: ${latitude}, ${longitude})`;
                        } else {
                            alert("تعذر جلب العنوان تلقائيًا.");
                        }
                    })
                    .catch((error) => {
                        console.error("حدث خطأ أثناء جلب العنوان:", error);
                        alert("حدث خطأ أثناء جلب العنوان.");
                    });
            },
            (error) => {
                alert("تعذر الحصول على الموقع. تأكد من منح الإذن للموقع.");
            }
        );
    } else {
        alert("المتصفح لا يدعم تحديد الموقع الجغرافي.");
    }
});
		
		
		
		
		
		
		document.querySelectorAll(".size-buttons").forEach(sizeGroup => {
    const buttons = sizeGroup.querySelectorAll(".size-btn");
    const priceElement = sizeGroup.closest(".menu-item").querySelector(".price");
    const defaultPrice = priceElement.getAttribute("data-default-price");

    buttons.forEach(button => {
        button.addEventListener("click", () => {
            // إزالة اللون الذهبي من جميع الأزرار في نفس المجموعة
            buttons.forEach(btn => btn.style.backgroundColor = "");

            // تلوين الزر المحدد باللون الذهبي
            button.style.backgroundColor = "#ffcc00"; 

            // تحديث السعر بناءً على الحجم المختار
            priceElement.textContent = button.getAttribute("data-price") + " $";
        });
    });
});



	</script>
	<?php $conn->close();?>
	
	
	
	

</body>
</html>
