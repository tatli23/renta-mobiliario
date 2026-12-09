<?php
require 'inc.php';

// Solo el cliente puede crear solicitudes
need('cliente');

// Productos para mostrar el inventario disponible.
$prods = q(DISP . ' ORDER BY nombre')->fetchAll();

// HU-05 / HU-12: crear la solicitud dentro de una transacción.
// Los productos se bloquean en orden ascendente para evitar que dos clientes
// aparten simultáneamente las mismas unidades.
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    csrf_check();

    $fecha = trim($_POST['fecha'] ?? '');
    $tipo = trim($_POST['tipo'] ?? '');
    $lugar = trim($_POST['lugar'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $cantidades = [];
    $error = '';

    if (!$fecha || !$tipo || !$lugar || !$telefono) {
        $error = 'Completa todos los datos del evento.';
    } elseif (!preg_match('/^[0-9+()\- ]{7,20}$/', $telefono)) {
        $error = 'Ingresa un teléfono válido (7 a 20 caracteres).';
    } elseif ($fecha < date('Y-m-d')) {
        $error = 'La fecha del evento no puede estar en el pasado.';
    }

    foreach ($_POST as $key => $value) {
        if (preg_match('/^q([0-9]+)$/', $key, $m)) {
            // Un campo vacío significa que el cliente no quiere ese producto
            $value = trim((string)$value);
            if ($value === '') {
                continue;
            }

            $n = filter_var($value, FILTER_VALIDATE_INT);
            if ($n === false || $n < 0) {
                $error = 'Las cantidades deben ser números enteros iguales o mayores que cero.';
                break;
            }
            $cantidades[(int)$m[1]] = $n;
        }
    }

    if (!$error && !array_filter($cantidades)) {
        $error = 'Selecciona al menos un producto.';
    }

    if (!$error) {
        try {
            $pdo->beginTransaction();

            // Bloqueo de filas de inventario. Todos los procesos de solicitud
            // adquieren los bloqueos en el mismo orden para reducir deadlocks.
            $locked = q('SELECT id, nombre, cantidad, precio FROM productos ORDER BY id FOR UPDATE')->fetchAll();
            $byId = [];
            foreach ($locked as $product) $byId[(int)$product['id']] = $product;

            $itemsSolicitud = [];
            foreach ($cantidades as $productId => $cantidad) {
                if ($cantidad === 0) continue;
                if (!isset($byId[$productId])) {
                    throw new RuntimeException('Uno de los productos seleccionados ya no existe.');
                }

                $reservado = (int)q(
                    "SELECT COALESCE(SUM(i.cantidad), 0)
                     FROM renta_items i
                     JOIN rentas r ON r.id = i.renta_id
                     WHERE i.producto_id = ?
                       AND r.estado IN ('Solicitado','Rentado','Entregado','Pagado')",
                    [$productId]
                )->fetchColumn();
                $disponible = (int)$byId[$productId]['cantidad'] - $reservado;

                if ($cantidad > $disponible) {
                    throw new RuntimeException('Solo hay ' . max(0, $disponible) . ' unidades disponibles de ' . $byId[$productId]['nombre'] . '. Actualiza la página e inténtalo de nuevo.');
                }
                $itemsSolicitud[] = [$byId[$productId], $cantidad];
            }

            if (!$itemsSolicitud) throw new RuntimeException('Selecciona al menos un producto.');

            q(
                "INSERT INTO rentas (cliente_id, fecha, tipo, lugar, telefono, estado)
                 VALUES (?, ?, ?, ?, ?, 'Solicitado')",
                [$_SESSION['uid'], $fecha, $tipo, $lugar, $telefono]
            );
            $rid = (int)$pdo->lastInsertId();

            foreach ($itemsSolicitud as [$product, $cantidad]) {
                q(
                    'INSERT INTO renta_items (renta_id, producto_id, nombre, precio, cantidad) VALUES (?, ?, ?, ?, ?)',
                    [$rid, $product['id'], $product['nombre'], $product['precio'], $cantidad]
                );
            }

            $pdo->commit();
            flash('Solicitud #' . $rid . ' registrada correctamente con estado Solicitado.');
            header('Location: mis.php');
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash($ex instanceof RuntimeException ? $ex->getMessage() : 'No fue posible registrar la solicitud. Inténtalo nuevamente.');
        }
    } else {
        flash($error);
    }
}

top('Nueva solicitud');
?>
<h2>Nueva solicitud de renta</h2>

<form method="post">
    <?= csrf_field() ?>
    <div class="card f">
        <label>Fecha del evento
            <input type="date" name="fecha" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['fecha'] ?? '') ?>" required>
        </label>

        <label>Tipo de evento
            <input name="tipo" maxlength="60" placeholder="Boda / cumpleaños" value="<?= e($_POST['tipo'] ?? '') ?>" required>
        </label>

        <label>Lugar o dirección
            <input name="lugar" maxlength="120" value="<?= e($_POST['lugar'] ?? '') ?>" required>
        </label>

        <label>Teléfono
            <input name="telefono" type="tel" maxlength="20" value="<?= e($_POST['telefono'] ?? '') ?>" required>
        </label>
    </div>

    <div class="card">
        <table>
            <tr>
                <th>Producto</th>
                <th>Precio</th>
                <th>Disponible</th>
                <th>Cantidad</th>
            </tr>

            <?php foreach ($prods as $p): ?>
                <tr>
                    <td><?= e($p['nombre']) ?></td>
                    <td><?= m($p['precio']) ?></td>
                    <td><?= (int)$p['disp'] ?></td>
                    <td>
                        <input class="qty" type="number" min="0" max="<?= max(0, $p['disp']) ?>"
                            data-precio="<?= e($p['precio']) ?>" placeholder="0" inputmode="numeric"
                            value="<?= e($_POST['q' . $p['id']] ?? '') ?>"
                            name="q<?= $p['id'] ?>" <?= $p['disp'] <= 0 ? 'disabled' : '' ?> style="width:90px">
                    </td>
                </tr>
            <?php endforeach ?>
        </table>

        <p><small>Escribe cantidad solo en los productos que necesites; los demás déjalos vacíos.</small></p>

        <p>Artículos en total: <b id="total">0</b> · Subtotal estimado (sin IVA): <b id="subtotal">$0.00</b></p>
    </div>

    <button id="enviar">Enviar solicitud</button>
</form>
<?php
bottom();