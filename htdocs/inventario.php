<?php
require 'inc.php';

// Solo el administrador puede entrar
need('admin');

// Guarda una foto subida y devuelve [nombre_de_archivo, error].
// Solo acepta imágenes reales (JPG, PNG, WEBP o GIF) de hasta 3 MB.
function guardar_foto($archivo) {
    if (empty($archivo['name']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, ''];
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        return [null, 'No se pudo subir la foto (error ' . (int)$archivo['error'] . ').'];
    }
    if ($archivo['size'] > 3 * 1024 * 1024) {
        return [null, 'La foto no puede pesar más de 3 MB.'];
    }

    // Se revisa el contenido real del archivo, no solo su nombre
    $info = @getimagesize($archivo['tmp_name']);
    $tipos = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF => 'gif'
    ];

    if (!$info || !isset($tipos[$info[2]])) {
        return [null, 'La foto debe ser una imagen JPG, PNG, WEBP o GIF.'];
    }

    if (!is_dir('fotos')) {
        @mkdir('fotos', 0755, true);
    }

    // Nombre aleatorio con extensión segura según el tipo detectado
    $nombre = bin2hex(random_bytes(8)) . '.' . $tipos[$info[2]];

    if (!move_uploaded_file($archivo['tmp_name'], 'fotos/' . $nombre)) {
        return [null, 'No se pudo guardar la foto en el servidor.'];
    }

    return [$nombre, ''];
}

// Borra una foto del disco si ningún producto la sigue usando
function borrar_foto($foto) {
    if (!$foto || $foto !== basename($foto)) {
        return;
    }
    $usos = q('SELECT COUNT(*) FROM productos WHERE foto = ?', [$foto])->fetchColumn();
    if (!$usos && is_file('fotos/' . $foto)) {
        @unlink('fotos/' . $foto);
    }
}

// Unidades de un producto que están en rentas activas
function reservadas($id) {
    return (int)q(
        "SELECT COALESCE(SUM(i.cantidad), 0)
         FROM renta_items i
         JOIN rentas r ON r.id = i.renta_id
         WHERE i.producto_id = ?
         AND r.estado IN ('Solicitado','Rentado','Entregado','Pagado')",
        [$id]
    )->fetchColumn();
}

// Procesar formularios (agregar, modificar o eliminar)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    csrf_check();

    if (isset($_POST['del'])) {
        $id = filter_var($_POST['del'], FILTER_VALIDATE_INT);

        // HU-04: verificar que el producto no esté en rentas activas
        if (!$id) {
            flash('Producto no válido.');
        } elseif (reservadas($id)) {
            flash('No se puede eliminar: el producto está en rentas activas.');
        } else {
            $foto = q('SELECT foto FROM productos WHERE id = ?', [$id])->fetchColumn();
            q('DELETE FROM productos WHERE id = ?', [$id]);
            borrar_foto($foto);
            flash('Producto eliminado.');
        }
    } else {
        // HU-03 y HU-04: validar los datos del formulario
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        $nombre = post('nombre');
        $categoria = post('categoria');
        $cantidad = filter_var($_POST['cantidad'] ?? '', FILTER_VALIDATE_INT);
        $precio = filter_var($_POST['precio'] ?? '', FILTER_VALIDATE_FLOAT);
        $error = '';

        if ($nombre === '' || $cantidad === false || $cantidad < 0 || $precio === false || $precio < 0) {
            $error = 'Completa nombre, cantidad y precio con valores válidos.';
        } elseif (strlen($nombre) > 80 || strlen($categoria) > 40) {
            $error = 'El nombre admite hasta 80 caracteres y la categoría hasta 40.';
        } elseif ($cantidad > 100000 || $precio > 1000000) {
            $error = 'La cantidad o el precio son demasiado grandes.';
        } elseif ($id && $cantidad < reservadas($id)) {
            $error = 'La existencia no puede ser menor a las ' . reservadas($id) . ' unidades que están en rentas activas.';
        }

        // Subir la foto si se eligió una
        $foto = null;
        if (!$error) {
            [$foto, $error] = guardar_foto($_FILES['foto'] ?? []);
        }

        if ($error) {
            flash($error);
        } else {
            if ($id) {
                // Modificar un producto existente
                $anterior = q('SELECT foto FROM productos WHERE id = ?', [$id])->fetchColumn();

                q(
                    'UPDATE productos
                    SET nombre = ?, categoria = ?, cantidad = ?, precio = ?, foto = COALESCE(?, foto)
                    WHERE id = ?',
                    [$nombre, $categoria, $cantidad, $precio, $foto, $id]
                );

                if ($foto) {
                    borrar_foto($anterior);
                }
            } else {
                // Agregar un producto nuevo
                q(
                    'INSERT INTO productos (nombre, categoria, cantidad, precio, foto)
                    VALUES (?, ?, ?, ?, ?)',
                    [$nombre, $categoria, $cantidad, $precio, $foto]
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
    $ed = q('SELECT * FROM productos WHERE id = ?', [(int)$_GET['edit']])->fetch() ?: null;
}

// Lista de productos con su disponibilidad
$productos = q(DISP . ' ORDER BY nombre')->fetchAll();
$categorias = q('SELECT DISTINCT categoria FROM productos WHERE categoria IS NOT NULL AND categoria <> "" ORDER BY categoria')->fetchAll(PDO::FETCH_COLUMN);

top('Inventario');
?>
<h2>Inventario</h2>

<form method="post" enctype="multipart/form-data" class="card f">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($ed['id'] ?? '') ?>">

    <label>Nombre
        <input name="nombre" maxlength="80" value="<?= e($ed['nombre'] ?? '') ?>" required>
    </label>

    <label>Categoría
        <input name="categoria" maxlength="40" list="categorias" value="<?= e($ed['categoria'] ?? '') ?>">
        <datalist id="categorias">
            <?php foreach ($categorias as $c): ?>
                <option value="<?= e($c) ?>">
            <?php endforeach ?>
        </datalist>
    </label>

    <label>Cantidad
        <input name="cantidad" type="number" min="0" value="<?= e($ed['cantidad'] ?? '') ?>" required>
    </label>

    <label>Precio de renta
        <input name="precio" type="number" step="0.01" min="0" value="<?= e($ed['precio'] ?? '') ?>" required>
    </label>

    <label>Foto (JPG, PNG, WEBP o GIF, máx. 3 MB)
        <input name="foto" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
    </label>

    <div class="actions">
        <button><?= $ed ? 'Guardar cambios' : 'Agregar producto' ?></button>
        <?php if ($ed): ?>
            <a class="btn ghost" href="inventario.php">Cancelar edición</a>
        <?php endif ?>
    </div>
</form>

<div class="card">
    <table class="tabla-inv">
        <tr>
            <th></th>
            <th>Producto</th>
            <th>Categoría</th>
            <th>Existencia</th>
            <th>Disponible</th>
            <th>Precio</th>
            <th></th>
        </tr>

        <?php foreach ($productos as $p): ?>
            <tr>
                <td class="foto">
                    <?php if (!empty($p['foto'])): ?>
                        <img class="thumb" src="fotos/<?= e($p['foto']) ?>" alt="" width="46" height="46" loading="lazy"
                             style="width:46px;height:46px;max-width:46px;object-fit:cover;border-radius:10px;display:block">
                    <?php else: ?>
                        <span class="thumb empty-thumb">🪑</span>
                    <?php endif ?>
                </td>
                <td class="nombre"><?= e($p['nombre']) ?></td>
                <td class="cat" data-label="Categoría"><?= e($p['categoria']) ?></td>
                <td class="exist" data-label="Existencia"><?= (int)$p['cantidad'] ?></td>
                <td class="disp" data-label="Disponible"><?= (int)$p['disp'] ?></td>
                <td class="precio" data-label="Precio"><?= m($p['precio']) ?></td>
                <td class="acciones" style="white-space:nowrap">
                    <a class="btn" href="inventario.php?edit=<?= (int)$p['id'] ?>">Editar</a>

                    <form method="post" class="in" data-confirm="¿Eliminar <?= e($p['nombre']) ?>?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="del" value="<?= (int)$p['id'] ?>">
                        <button class="rojo">Eliminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
    </table>
</div>
<?php
bottom();
