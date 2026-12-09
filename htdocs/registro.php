<?php
require 'inc.php';

// Quien ya inició sesión no necesita crear otra cuenta
if (!empty($_SESSION['uid'])) {
    header('Location: index.php');
    exit;
}

$nombre = '';
$correo = '';

// Registro de cuentas nuevas. Siempre se crean con el rol "cliente":
// el rol nunca se toma del formulario.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $nombre = preg_replace('/\s+/', ' ', post('nombre'));
    $correo = strtolower(post('correo'));
    $password = (string)($_POST['password'] ?? '');
    $confirmar = (string)($_POST['confirmar'] ?? '');
    $error = '';

    if (post('web') !== '') {
        // Campo trampa: solo lo llenan los bots
        $error = 'No fue posible crear la cuenta.';
    } elseif (!preg_match('/^\p{L}[\p{L} .\'-]{1,79}$/u', $nombre)) {
        $error = 'Escribe tu nombre completo (2 a 80 letras).';
    } elseif (strlen($correo) > 80 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'Escribe un correo electrónico válido.';
    } elseif ($e = pw_error($password)) {
        $error = $e;
    } elseif ($password !== $confirmar) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (q('SELECT COUNT(*) FROM usuarios WHERE correo = ?', [$correo])->fetchColumn()) {
        $error = 'Ya existe una cuenta con ese correo. Inicia sesión o usa otro correo.';
    }

    if (!$error) {
        try {
            q(
                "INSERT INTO usuarios (nombre, correo, pw, rol, intentos, bloqueado)
                 VALUES (?, ?, ?, 'cliente', 0, 0)",
                [$nombre, $correo, pw_hash($password)]
            );
            $id = (int)$pdo->lastInsertId();

            // Entra directo con su cuenta nueva
            login_user(['id' => $id, 'nombre' => $nombre, 'rol' => 'cliente']);
            flash('¡Cuenta creada! Bienvenido(a), ' . $nombre . '.');
            header('Location: catalogo.php');
            exit;
        } catch (PDOException $ex) {
            // 23000 = correo duplicado (dos registros al mismo tiempo)
            $error = $ex->getCode() === '23000'
                ? 'Ya existe una cuenta con ese correo. Inicia sesión o usa otro correo.'
                : 'No fue posible crear la cuenta. Inténtalo nuevamente.';
        }
    }

    flash($error);
}

top('Crear cuenta');
?>
<form method="post" class="card auth-card" autocomplete="on" novalidate>
    <?= csrf_field() ?>
    <h2>Crear cuenta</h2>
    <p>Regístrate para solicitar mobiliario para tu evento.</p>

    <p>
        <label>Nombre completo
            <input name="nombre" required maxlength="80" autocomplete="name"
                   value="<?= e($nombre) ?>" placeholder="Ej. María López">
        </label>
    </p>

    <p>
        <label>Correo electrónico
            <input name="correo" type="email" required maxlength="80" autocomplete="email"
                   value="<?= e($correo) ?>" placeholder="usuario@ejemplo.com">
        </label>
    </p>

    <p>
        <label>Contraseña
            <input name="password" id="pw" type="password" required minlength="8" maxlength="72"
                   autocomplete="new-password" data-meter="pw-meter">
        </label>
        <span class="pw-meter" id="pw-meter" aria-hidden="true"><i></i></span>
        <small class="hint">Mínimo 8 caracteres, con al menos una letra y un número.</small>
    </p>

    <p>
        <label>Confirmar contraseña
            <input name="confirmar" id="pw2" type="password" required minlength="8" maxlength="72"
                   autocomplete="new-password">
        </label>
        <small class="hint" id="pw-match"></small>
    </p>

    <p class="check">
        <label class="inline"><input type="checkbox" data-toggle-pw="pw,pw2"> Mostrar contraseñas</label>
    </p>

    <!-- Campo trampa contra bots: debe quedar vacío -->
    <div class="hp" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">
        <label>No llenar este campo <input name="web" tabindex="-1" autocomplete="off"></label>
    </div>

    <button>Crear mi cuenta</button>

    <p class="auth-alt"><small>¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></small></p>
</form>
<?php
bottom();
