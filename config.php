<?php

$host = "localhost";
$usuario = "root";
$password = "root";
$database = "chambitas_db";
$puerto = 3306;

$conn = new mysqli($host, $usuario, $password, $database, $puerto);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

?>