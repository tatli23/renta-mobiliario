<?php
require 'inc.php';

// HU-01: procesar el formulario de inicio de sesión
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $correo = strtolower(trim($_POST['correo']));
    $password = $_POST['password'];

    // Buscar al usuario por correo
    $u = q('SELECT * FROM usuarios WHERE correo = ?', [$correo])->fetch();

    if ($u && $u['bloqueado'] > time()) {
        // Cuenta bloqueada por demasiados intentos
        $minutos = intdiv($u['bloqueado'] - time(), 60) + 1;
        flash('Cuenta bloqueada por demasiados intentos. Intenta de nuevo en ' . $minutos . ' min.');
    } elseif ($u && hash_equals($u['pw'], hash('sha256', $correo . $password))) {
        // Credenciales correctas: reiniciar intentos y guardar la sesión
        q('UPDATE usuarios SET intentos = 0 WHERE id = ?', [$u['id']]);

        $_SESSION = [
            'uid' => $u['id'],
            'nombre' => $u['nombre'],
            'rol' => $u['rol']
        ];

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
<form method="post" class="card" style="max-width:380px;margin:40px auto">
    <h2>Iniciar sesión</h2>
    <p>Ingresa con tu cuenta para continuar.</p>

    <p>Correo
        <input name="correo" type="email" required placeholder="usuario@ejemplo.com">
    </p>

    <p>Contraseña
        <input name="password" type="password" required>
    </p>

    <button>Entrar a mi cuenta</button>

    <p><small>¿No tienes cuenta? <a href="registro.php">Crea una aquí</a></small></p>

    <p><small>Demo: admin@demo.com / Admin123 · encargado@demo.com / Encargado1 · cliente@demo.com / Cliente123</small></p>
</form>
<?php
bottom();