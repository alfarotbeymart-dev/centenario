<?php
$host = 'localhost';
$dbname = 'centenario'; // Pon aquí el nombre exacto de tu base de datos
$user = 'root';         // En XAMPP/LAMPP el usuario por defecto es root
$pass = '';             // En XAMPP/LAMPP la contraseña por defecto está vacía

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    // Configuramos PDO para que lance excepciones en caso de error
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}
?>