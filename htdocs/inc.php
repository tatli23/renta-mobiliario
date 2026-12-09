<?php
// Configuración general de la aplicación

// Si es false se oculta el recuadro con las cuentas de demostración del login
const DEMO = true;

// Cookies de sesión más seguras (HttpOnly, SameSite y Secure cuando hay HTTPS)
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Conexión a MySQL (ajusta usuario y contraseña si es necesario)
try {
    $pdo = new PDO(
        'mysql:host=sql206.infinityfree.com;dbname=if0_43598456_renta_mobiliario;charset=utf8mb4',
        'if0_43598456',
        'RMobiliario123',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $ex) {
    // No mostrar usuario ni contraseña si la conexión falla
    error_log('Error de conexión: ' . $ex->getMessage());
    http_response_code(500);
    exit('No se pudo conectar con la base de datos. Revisa los datos de conexión en inc.php.');
}

// Porcentaje de IVA
const IVA = 0.16;

// Flujo de estados permitido para cada renta
const NEXT = [
    'Solicitado' => ['Cancelada'],
    'Rentado' => ['Entregado', 'Cancelada'],
    'Entregado' => ['Pagado', 'Devuelto'],
    'Pagado' => ['Devuelto'],
    'Devuelto' => [],
    'Cancelada' => []
];

// HU-12: disponibilidad = existencia - unidades en rentas activas
const DISP = "SELECT p.*,
    p.cantidad - COALESCE((
        SELECT SUM(i.cantidad)
        FROM renta_items i
        JOIN rentas r ON r.id = i.renta_id
        WHERE i.producto_id = p.id
        AND r.estado IN ('Solicitado','Rentado','Entregado','Pagado')
    ), 0) AS disp
    FROM productos p";

// Token CSRF para proteger operaciones que modifican información.
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check() {
    $sent = $_POST['csrf'] ?? '';
    if (!$sent || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('La sesión del formulario expiró o la solicitud no es válida. Regresa e inténtalo de nuevo.');
    }
}

// Ejecuta una consulta con parámetros y devuelve el resultado
function q($sql, $a = []) {
    global $pdo;
    $s = $pdo->prepare($sql);
    $s->execute($a);
    return $s;
}

// Escapa texto para mostrarlo de forma segura en HTML
function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// Da formato de dinero a un número
function m($n) {
    return '$' . number_format($n, 2);
}

// Guarda un mensaje para mostrarlo en la siguiente página
function flash($t) {
    $_SESSION['f'][] = $t;
}

// Valor enviado por POST (texto recortado) o cadena vacía
function post($k) {
    return trim((string)($_POST[$k] ?? ''));
}

// Clase de color para cada estado de una renta
function tag_class($estado) {
    return [
        'Solicitado' => 'low',
        'Rentado' => 'rent',
        'Entregado' => 'info',
        'Pagado' => 'ok',
        'Devuelto' => '',
        'Cancelada' => 'no'
    ][$estado] ?? '';
}

// ---------- Contraseñas ----------

// Guarda las contraseñas con bcrypt (60 caracteres, caben en la columna pw)
function pw_hash($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

// Verifica la contraseña. Acepta también el formato antiguo (sha256) de las
// cuentas demo; en ese caso el login lo convierte a bcrypt automáticamente.
function pw_ok($u, $correo, $password) {
    if (str_starts_with((string)$u['pw'], '$2y$')) {
        return password_verify($password, $u['pw']);
    }
    return hash_equals((string)$u['pw'], hash('sha256', $correo . $password));
}

// Reglas de contraseña. Devuelve un mensaje de error o '' si es válida.
function pw_error($password) {
    if (strlen($password) < 8) {
        return 'La contraseña debe tener al menos 8 caracteres.';
    }
    if (strlen($password) > 72) {
        return 'La contraseña no puede tener más de 72 caracteres.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'La contraseña debe incluir al menos una letra y un número.';
    }
    return '';
}

// Inicia la sesión de un usuario (renueva el id de sesión por seguridad)
function login_user($u) {
    session_regenerate_id(true);
    $_SESSION = [
        'uid' => $u['id'],
        'nombre' => $u['nombre'],
        'rol' => $u['rol']
    ];
}

// Devuelve los productos de una renta
function items($id) {
    return q('SELECT * FROM renta_items WHERE renta_id = ?', [$id])->fetchAll();
}

// Calcula el subtotal de una renta
function sub($id) {
    $t = 0;

    foreach (items($id) as $i) {
        $t += $i['precio'] * $i['cantidad'];
    }

    return $t;
}

// HU-01: control de acceso según el rol
function need(...$roles) {
    // Si no hay sesión, va al login
    if (empty($_SESSION['uid'])) {
        header('Location: login.php');
        exit;
    }

    // Si el rol no tiene permiso, muestra acceso denegado
    if ($roles && !in_array($_SESSION['rol'], $roles)) {
        http_response_code(403);
        top('Acceso denegado');
        echo '<div class=card><h2>Acceso denegado</h2><p>Tu rol no tiene permiso para esta función.</p></div>';
        bottom();
        exit;
    }
}

// Imprime el inicio de la página y el menú según el rol
function top($t = '') {
    $r = $_SESSION['rol'] ?? '';

    echo '<!doctype html><html lang=es><meta charset=utf-8>';
    echo '<meta name=viewport content="width=device-width,initial-scale=1">';
    echo '<title>' . e($t) . ' - RentaMobiliario</title>';
    echo '<link rel=stylesheet href=assets/style.css?v=' . (int)@filemtime(__DIR__ . '/assets/style.css') . '>';
    echo '<header><b>RM RentaMobiliario</b>';

    // Menú de navegación
    if ($r) {
        echo '<a href=catalogo.php>Catálogo</a>';

        if ($r == 'cliente') {
            echo '<a href=solicitud.php>Nueva solicitud</a>';
            echo '<a href=mis.php>Mis solicitudes</a>';
        }

        if ($r == 'encargado') {
            echo '<a href=rentas.php>Rentas</a>';
        }

        if ($r == 'admin') {
            echo '<a href=inventario.php>Inventario</a>';
        }

        echo '<a href=perfil.php>Mi cuenta</a>';
        echo '<span>' . e($_SESSION['nombre']) . ' (' . e($r) . ')</span>';
        echo '<a href=logout.php>Salir</a>';
    } else {
        echo '<a href=login.php>Iniciar sesión</a>';
        echo '<a href=registro.php class=nav-cta>Crear cuenta</a>';
    }

    echo '</header><main>';

    // Mensajes pendientes
    foreach ($_SESSION['f'] ?? [] as $f) {
        echo '<div class=msg>' . e($f) . '</div>';
    }

    unset($_SESSION['f']);
}

// Imprime el cierre de la página
function bottom() {
    echo '</main><script src=assets/app.js?v=' . (int)@filemtime(__DIR__ . '/assets/app.js') . '></script>';
}
