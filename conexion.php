<?php
$servername = "localhost";
$username = "root"; 
$password = "";     
$dbname   = "reciclapp_flujo_db";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
   
    error_log("Error de conexión a la base de datos (conexion.php): " . $conn->connect_error);
    
    $conn = null; 
} else {
    $conn->set_charset("utf8mb4");
}
?>