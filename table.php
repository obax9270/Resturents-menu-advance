<?php
session_start(); // بدء الجلسة

// إنشاء user_id مؤقت لكل جهاز
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = uniqid(); // إنشاء معرف فريد
}

// جلب user_id الحالي
$user_id = $_SESSION['user_id'];

// جلب رقم الطاولة من الرابط
if (isset($_GET['table_number'])) {
    $table_number = intval($_GET['table_number']); // حماية من الإدخالات الضارة
} else {
    die("رقم الطاولة غير موجود في الرابط.");
}

// تسجيل البيانات (رقم الطاولة، user_id، التاريخ والوقت) في قاعدة البيانات
include("db/db.php");

$date = date("Y-m-d"); // تاريخ اليوم
$time = date("H:i:s"); // الوقت الحالي

// التحقق من وجود فاتورة جارية لنفس المستخدم ورقم الطاولة
$checkSql = "SELECT id FROM bill WHERE tabel_number = '$table_number' AND user_id = '$user_id'";
$result = $conn->query($checkSql);

if ($result->num_rows > 0) {
    // إذا كانت الفاتورة موجودة
    $bill = $result->fetch_assoc();
    $bill_id = $bill['id'];
    echo "تم استخدام الفاتورة الحالية برقم: $bill_id";
} else {
    // إذا لم تكن الفاتورة موجودة، إنشاء فاتورة جديدة
    $insertSql = "INSERT INTO bill (tabel_number, user_id, date, time) 
                  VALUES ('$table_number', '$user_id', '$date', '$time')";
    if ($conn->query($insertSql) === TRUE) {
        $bill_id = $conn->insert_id; // الحصول على ID الفاتورة الجديدة
        echo "تم إنشاء الفاتورة برقم: $bill_id";
    } else {
        echo "حدث خطأ أثناء إنشاء الفاتورة: " . $conn->error;
        exit;
    }
}

// تخزين رقم الطاولة في الجلسة
$_SESSION['tabel_number'] = $table_number;

// إعادة التوجيه إلى الصفحة الرئيسية
header("Location: index.php");
$conn->close();
?>
