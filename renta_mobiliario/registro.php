<?php
require 'inc.php';

// Si ya hay una sesión iniciada, no tiene caso registrarse otra vez
if (!empty($_SESSION['uid'])) {
    header('Location: index.php');
    exit;
}

// Valores que se vuelven a mostrar en el formulario si hay un error
$nombre = '';
$correo = '';

// Registro de nuevos clientes
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    csrf_check();

    $nombre = trim($_POST['nombre'] ?? '');
    $correo = strtolower(trim($_POST['correo'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';
    $error = '';

    // Validaciones
    if (!$nombre || !$correo || !$password || !$confirmar) {
        $error = 'Completa todos los campos.';
    } elseif (mb_strlen($nombre) > 80) {
        $error = 'El nombre no puede tener más de 80 caracteres.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 80) {
        $error = 'Ingresa un correo válido (máximo 80 caracteres).';
    } elseif (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'La contraseña debe tener al menos 8 caracteres, con letras y números.';
    } elseif ($password !== $confirmar) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (q('SELECT id FROM usuarios WHERE correo = ?', [$correo])->fetch()) {
        $error = 'Ya existe una cuenta con ese correo.';
    }

    if ($error) {
        flash($error);
    } else {
        try {
            // El rol siempre es "cliente": nunca se toma del formulario
            q(
                'INSERT INTO usuarios (nombre, correo, pw, rol, intentos, bloqueado) VALUES (?, ?, ?, ?, 0, 0)',
                [$nombre, $correo, hash('sha256', $correo . $password), 'cliente']
            );

            $uid = $pdo->lastInsertId();

            // Inicia sesión automáticamente con la cuenta recién creada
            session_regenerate_id(true);
            $_SESSION = [
                'uid' => (int)$uid,
                'nombre' => $nombre,
                'rol' => 'cliente'
            ];
            flash('¡Cuenta creada! Bienvenido(a), ' . $nombre . '.');

            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            // 23000 = correo duplicado (dos registros al mismo tiempo)
            if ($ex->getCode() == '23000') {
                flash('Ya existe una cuenta con ese correo.');
            } else {
                throw $ex;
            }
        }
    }
}

top('Crear cuenta');
?>
<form method="post" class="card" style="max-width:380px;margin:40px auto">
    <?= csrf_field() ?>
    <h2>Crear cuenta</h2>
    <p>Regístrate como cliente para solicitar la renta de mobiliario.</p>

    <p>Nombre completo
        <input name="nombre" type="text" required maxlength="80" value="<?= e($nombre) ?>" placeholder="María López">
    </p>

    <p>Correo
        <input name="correo" type="email" required maxlength="80" value="<?= e($correo) ?>" placeholder="usuario@ejemplo.com">
    </p>

    <p>Contraseña
        <input name="password" type="password" required minlength="8" autocomplete="new-password">
        <small>Mínimo 8 caracteres, con letras y números.</small>
    </p>

    <p>Confirmar contraseña
        <input name="confirmar" type="password" required minlength="8" autocomplete="new-password">
    </p>

    <button>Crear mi cuenta</button>

    <p><small>¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></small></p>
</form>
<?php
bottom();
