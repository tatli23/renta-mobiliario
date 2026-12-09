<?php
require 'inc.php';

// Página de inicio según el rol
$inicio = [
    'cliente' => 'catalogo.php',
    'admin' => 'inventario.php',
    'encargado' => 'rentas.php'
];

// Sin sesión va al login; con sesión, a su página
if (empty($_SESSION['rol']) || !isset($inicio[$_SESSION['rol']])) {
    header('Location: login.php');
} else {
    header('Location: ' . $inicio[$_SESSION['rol']]);
}
exit;
