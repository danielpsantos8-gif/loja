<?php
$servidor = getenv('MYSQLHOST') ?: 'localhost';
$usuario  = getenv('MYSQLUSER') ?: 'root';
$senha    = getenv('MYSQLPASSWORD') ?: '';
$banco    = getenv('MYSQLDATABASE') ?: 'loja_masculina';
$porta    = getenv('MYSQLPORT') ?: 3306;

$conn = new mysqli($servidor, $usuario, $senha, $banco, (int)$porta);

if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}
?>