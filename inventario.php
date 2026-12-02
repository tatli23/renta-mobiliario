<?php
require 'inc.php';

// Solo el administrador puede entrar
need('admin');

// Procesar formularios (agregar, modificar o eliminar)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['del'])) {
        // HU-04: verificar que el producto no esté en rentas activas
        $enUso = q(
            "SELECT COUNT(*)
            FROM renta_items i
            JOIN rentas r ON r.id = i.renta_id
            WHERE i.producto_id = ?
            AND r.estado IN ('Solicitado','Entregado','Pagado')",
            [$_POST['del']]
        )->fetchColumn();

        if ($enUso) {
            flash('No se puede eliminar: el producto está en rentas activas.');
        } else {
            q('DELETE FROM productos WHERE id = ?', [$_POST['del']]);
            flash('Producto eliminado.');
        }
    } else {
        // HU-03 y HU-04: validar los datos del formulario
        $nombre = trim($_POST['nombre']);
        $cantidad = filter_var($_POST['cantidad'], FILTER_VALIDATE_INT);
        $precio = filter_var($_POST['precio'], FILTER_VALIDATE_FLOAT);

        if ($nombre === '' || $cantidad === false || $cantidad < 0 || $precio === false || $precio < 0) {
            flash('Completa nombre, cantidad y precio con valores válidos.');
        } else {
            // Subir la foto si se eligió una
            $foto = null;

            if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] == 0) {
                @mkdir('fotos');
                $foto = time() . '_' . preg_replace('/[^\w.]/', '_', $_FILES['foto']['name']);
                move_uploaded_file($_FILES['foto']['tmp_name'], 'fotos/' . $foto);
            }

            if (!empty($_POST['id'])) {
                // Modificar un producto existente
                q(
                    'UPDATE productos
                    SET nombre = ?, categoria = ?, cantidad = ?, precio = ?, foto = COALESCE(?, foto)
                    WHERE id = ?',
                    [$nombre, $_POST['categoria'], $cantidad, $precio, $foto, $_POST['id']]
                );
            } else {
                // Agregar un producto nuevo
                q(
                    'INSERT INTO productos (nombre, categoria, cantidad, precio, foto)
                    VALUES (?, ?, ?, ?, ?)',
                    [$nombre, $_POST['categoria'], $cantidad, $precio, $foto]
                );
            }

            flash('Producto guardado.');
        }
    }

    header('Location: inventario.php');
    exit;
}

// Si se pidió editar, cargar el producto en el formulario
$ed = null;

if (isset($_GET['edit'])) {
    $ed = q('SELECT * FROM productos WHERE id = ?', [$_GET['edit']])->fetch();
}

// Lista de productos con su disponibilidad
$productos = q(DISP . ' ORDER BY nombre')->fetchAll();

top('Inventario');
?>
<h2>Inventario</h2>

<form method="post" enctype="multipart/form-data" class="card f">
    <input type="hidden" name="id" value="<?= e($ed['id'] ?? '') ?>">

    <label>Nombre
        <input name="nombre" value="<?= e($ed['nombre'] ?? '') ?>" required>
    </label>

    <label>Categoría
        <input name="categoria" value="<?= e($ed['categoria'] ?? '') ?>">
    </label>

    <label>Cantidad
        <input name="cantidad" type="number" min="0" value="<?= e($ed['cantidad'] ?? '') ?>" required>
    </label>

    <label>Precio de renta
        <input name="precio" type="number" step="0.01" min="0" value="<?= e($ed['precio'] ?? '') ?>" required>
    </label>

    <label>Foto
        <input name="foto" type="file" accept="image/*">
    </label>

    <button><?= $ed ? 'Guardar cambios' : 'Agregar producto' ?></button>
</form>

<div class="card">
    <table>
        <tr>
            <th>Producto</th>
            <th>Categoría</th>
            <th>Existencia</th>
            <th>Disponible</th>
            <th>Precio</th>
            <th></th>
        </tr>

        <?php foreach ($productos as $p): ?>
            <tr>
                <td><?= e($p['nombre']) ?></td>
                <td><?= e($p['categoria']) ?></td>
                <td><?= $p['cantidad'] ?></td>
                <td><?= $p['disp'] ?></td>
                <td><?= m($p['precio']) ?></td>
                <td>
                    <a class="btn" href="inventario.php?edit=<?= $p['id'] ?>">Editar</a>

                    <form method="post" class="in" data-confirm="¿Eliminar <?= e($p['nombre']) ?>?">
                        <input type="hidden" name="del" value="<?= $p['id'] ?>">
                        <button class="rojo">Eliminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
    </table>
</div>
<?php
bottom();