<?php
require 'inc.php';

// Si ya hay sesión, no hace falta volver a entrar
if (!empty($_SESSION['uid'])) {
    header('Location: index.php');
    exit;
}

// HU-01: procesar el formulario de inicio de sesión
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    csrf_check();

    $correo = strtolower(post('correo'));
    $password = (string)($_POST['password'] ?? '');

    // Buscar al usuario por correo
    $u = q('SELECT * FROM usuarios WHERE correo = ?', [$correo])->fetch();

    if ($u && $u['bloqueado'] > time()) {
        // Cuenta bloqueada por demasiados intentos
        $minutos = (int)ceil(($u['bloqueado'] - time()) / 60);
        flash('Cuenta bloqueada por demasiados intentos. Intenta de nuevo en ' . $minutos . ' min.');
    } elseif ($u && pw_ok($u, $correo, $password)) {
        // Credenciales correctas: reiniciar intentos y, si la contraseña
        // seguía en el formato antiguo, guardarla con bcrypt.
        if (!str_starts_with((string)$u['pw'], '$2y$')) {
            q('UPDATE usuarios SET intentos = 0, bloqueado = 0, pw = ? WHERE id = ?', [pw_hash($password), $u['id']]);
        } else {
            q('UPDATE usuarios SET intentos = 0, bloqueado = 0 WHERE id = ?', [$u['id']]);
        }

        login_user($u);

        header('Location: index.php');
        exit;
    } else {
        // Credenciales incorrectas: sumar un intento
        if ($u) {
            $intentos = $u['intentos'] + 1;

            // A los 3 intentos se bloquea 5 minutos
            $bloqueo = $intentos >= 3 ? time() + 300 : 0;

            q(
                'UPDATE usuarios SET intentos = ?, bloqueado = ? WHERE id = ?',
                [$bloqueo ? 0 : $intentos, $bloqueo, $u['id']]
            );
        }

        flash('Usuario o contraseña incorrectos.');
    }
}

top('Iniciar sesión');
?>
<form method="post" class="card auth-card">
    <?= csrf_field() ?>
    <h2>Iniciar sesión</h2>
    <p>Ingresa con tu cuenta para continuar.</p>

    <p>
        <label>Correo
            <input name="correo" type="email" required autocomplete="username"
                   value="<?= e(strtolower(post('correo'))) ?>" placeholder="usuario@ejemplo.com">
        </label>
    </p>

    <p>
        <label>Contraseña
            <input name="password" id="pw" type="password" required autocomplete="current-password">
        </label>
    </p>

    <p class="check">
        <label class="inline"><input type="checkbox" data-toggle-pw="pw"> Mostrar contraseña</label>
    </p>

    <button>Entrar a mi cuenta</button>

    <p class="auth-alt"><small>¿Aún no tienes cuenta? <a href="registro.php">Crea una gratis</a></small></p>

    <?php if (DEMO): ?>
        <p><small>Demo: admin@demo.com / Admin123 · encargado@demo.com / Encargado1 · cliente@demo.com / Cliente123</small></p>
    <?php endif ?>
</form>
<?php
bottom();
