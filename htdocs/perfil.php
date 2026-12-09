<?php
require 'inc.php';

// Cualquier usuario con sesión puede ver y editar su cuenta
need();

$u = q('SELECT id, nombre, correo, rol, pw FROM usuarios WHERE id = ?', [$_SESSION['uid']])->fetch();

if (!$u) {
    // La cuenta ya no existe
    header('Location: logout.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['guardar_nombre'])) {
        // Cambiar el nombre
        $nombre = preg_replace('/\s+/', ' ', post('nombre'));

        if (!preg_match('/^\p{L}[\p{L} .\'-]{1,79}$/u', $nombre)) {
            flash('Escribe un nombre válido (2 a 80 letras).');
        } else {
            q('UPDATE usuarios SET nombre = ? WHERE id = ?', [$nombre, $u['id']]);
            $_SESSION['nombre'] = $nombre;
            flash('Nombre actualizado.');
        }
    } elseif (isset($_POST['cambiar_pw'])) {
        // Cambiar la contraseña (pide la actual)
        $actual = (string)($_POST['actual'] ?? '');
        $nueva = (string)($_POST['nueva'] ?? '');
        $confirmar = (string)($_POST['confirmar'] ?? '');

        if (!pw_ok($u, $u['correo'], $actual)) {
            flash('La contraseña actual no es correcta.');
        } elseif ($e = pw_error($nueva)) {
            flash($e);
        } elseif ($nueva !== $confirmar) {
            flash('Las contraseñas nuevas no coinciden.');
        } else {
            q('UPDATE usuarios SET pw = ?, intentos = 0, bloqueado = 0 WHERE id = ?', [pw_hash($nueva), $u['id']]);
            session_regenerate_id(true);
            flash('Contraseña actualizada.');
        }
    }

    header('Location: perfil.php');
    exit;
}

top('Mi cuenta');
?>
<h2>Mi cuenta</h2>

<div class="card auth-card wide">
    <h3>Mis datos</h3>
    <p><small>Correo: <b><?= e($u['correo']) ?></b> · Rol: <b><?= e($u['rol']) ?></b></small></p>

    <form method="post">
        <?= csrf_field() ?>
        <p>
            <label>Nombre completo
                <input name="nombre" required maxlength="80" value="<?= e($u['nombre']) ?>">
            </label>
        </p>
        <button name="guardar_nombre" value="1">Guardar nombre</button>
    </form>
</div>

<div class="card auth-card wide">
    <h3>Cambiar contraseña</h3>

    <form method="post">
        <?= csrf_field() ?>
        <p>
            <label>Contraseña actual
                <input name="actual" id="pw0" type="password" required autocomplete="current-password">
            </label>
        </p>
        <p>
            <label>Contraseña nueva
                <input name="nueva" id="pw" type="password" required minlength="8" maxlength="72"
                       autocomplete="new-password" data-meter="pw-meter">
            </label>
            <span class="pw-meter" id="pw-meter" aria-hidden="true"><i></i></span>
            <small class="hint">Mínimo 8 caracteres, con al menos una letra y un número.</small>
        </p>
        <p>
            <label>Confirmar contraseña nueva
                <input name="confirmar" id="pw2" type="password" required minlength="8" maxlength="72"
                       autocomplete="new-password">
            </label>
            <small class="hint" id="pw-match"></small>
        </p>
        <p class="check">
            <label class="inline"><input type="checkbox" data-toggle-pw="pw0,pw,pw2"> Mostrar contraseñas</label>
        </p>
        <button name="cambiar_pw" value="1">Actualizar contraseña</button>
    </form>
</div>
<?php
bottom();
