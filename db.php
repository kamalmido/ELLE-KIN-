<?php
// db.php - Connexion à la base de données MySQL

$host = "localhost";
$user = "root";       // ضع اسم المستخدم MySQL (عادة root في XAMPP)
$pass = "";           // ضع كلمة مرور MySQL (افتراضيًا فارغ في XAMPP)
$db   = "kine";       // اسم قاعدة البيانات التي أنشأتها

$mysqli = new mysqli($host, $user, $pass, $db);

// Vérification de connexion
if ($mysqli->connect_errno) {
    die("Échec de connexion MySQL: " . $mysqli->connect_error);
}

// Définir l'encodage UTF8
$mysqli->set_charset("utf8mb4");
?>
