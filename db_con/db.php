<?php
// C:\xampp\htdocs\InformationCenter\db_con\db.php
// สร้างตัวแปร $pdo (PDO) สำหรับเชื่อมต่อฐานข้อมูล MySQL

declare(strict_types=1);

// ===== ตั้งค่าการเชื่อมต่อ (แก้ให้ตรงกับเครื่องคุณ) =====
const DB_HOST = '172.16.190.48';
const DB_NAME = 'inform_center'; // << เปลี่ยนเป็นชื่อฐานข้อมูลจริงของคุณ
const DB_USER = 'kittikon20';               // XAMPP ปกติเป็น root
const DB_PASS = '165990123zz';                   // XAMPP ปกติค่าว่าง

date_default_timezone_set('Asia/Bangkok');

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// ถ้ามี $pdo อยู่แล้วจะไม่สร้างซ้ำ
if (!isset($pdo) || !($pdo instanceof PDO)) {
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            $options
        );
    } catch (PDOException $e) {
        http_response_code(500);
        die('DB connect failed: ' . $e->getMessage());
    }
}
