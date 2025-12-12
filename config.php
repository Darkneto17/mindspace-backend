<?php
$host = "localhost";
$user = "root";        // usuario de MySQL (por defecto en XAMPP)
$pass = "";            // si tu MySQL tiene contraseña, ponla aquí
$db   = "mindspace_db";

$connection = new mysqli($host, $user, $pass, $db);

if ($connection->connect_errno) {
    http_response_code(500);
    echo json_encode([
        "error" => "Error de conexión a la base de datos",
        "detail" => $connection->connect_error
    ]);
    exit();
}

$connection->set_charset("utf8mb4");
?>
