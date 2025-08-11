<?php
if (isset($_GET['bill_id'])) {
    $billId = intval($_GET['bill_id']);
} else {
    die("رقم الفاتورة غير موجود.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>شكراً لك</title>
    <style>
        body {
            background-color: #121212; /* خلفية داكنة */
            color: #ffffff; /* النص أبيض */
            font-family: 'Arial', sans-serif;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            text-align: center;
        }

        .container {
            background-color: #1e1e1e; /* خلفية فاتحة قليلاً */
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.5); /* ظل جميل */
            width: 90%;
            max-width: 400px;
        }

        .container h1 {
            color: #4caf50; /* لون النص الرئيسي */
            margin-bottom: 20px;
            font-size: 2rem;
        }

        .container p {
            margin: 10px 0;
            font-size: 1.2rem;
            color: #e0e0e0; /* لون نص ثانوي */
        }

        .container strong {
            color: #ffffff; /* لون مميز للرقم */
            font-size: 1.5rem;
        }

        .button {
            margin-top: 20px;
            padding: 10px 20px;
            font-size: 1rem;
            color: #ffffff;
            background-color: #4caf50; /* لون الزر */
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }

        .button:hover {
            background-color: #45a049; /* لون عند التمرير */
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>شكراً لطلبك!</h1>
        <p>تم إنشاء طلبك بنجاح.</p>
        <p>رقم الفاتورة: <strong><?php echo $billId; ?></strong></p>
		<p>لانشاء طلب جديد يرجى تصوير QR code</p>
       <img src="images/ani_scanQR.gif">
    </div>
</body>
</html>
