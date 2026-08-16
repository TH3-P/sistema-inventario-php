<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.php");
    exit;
}

// 1. Agregar producto
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'add') {
    $nombre = trim($_POST['nombre']);
    $cantidad = (int)$_POST['cantidad'];
    $precio = (float)$_POST['precio'];

    if (!empty($nombre) && $cantidad > 0 && $precio >= 0) {
        $stmt = $pdo->prepare("INSERT INTO productos (nombre, cantidad, precio) VALUES (:nombre, :cantidad, :precio)");
        $stmt->execute([
            'nombre'   => $nombre,
            'cantidad' => $cantidad,
            'precio'   => $precio
        ]);
        header("Location: inventario.php");
        exit;
    }
}

// 2. Editar / Actualizar producto
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    $nombre = trim($_POST['nombre']);
    $cantidad = (int)$_POST['cantidad'];
    $precio = (float)$_POST['precio'];

    if ($id > 0 && !empty($nombre) && $cantidad >= 0 && $precio >= 0) {
        $stmt = $pdo->prepare("UPDATE productos SET nombre = :nombre, cantidad = :cantidad, precio = :precio WHERE id = :id");
        $stmt->execute([
            'id'       => $id,
            'nombre'   => $nombre,
            'cantidad' => $cantidad,
            'precio'   => $precio
        ]);
        header("Location: inventario.php");
        exit;
    }
}

// 3. Eliminar producto
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM productos WHERE id = :id");
    $stmt->execute(['id' => $id]);
    header("Location: inventario.php");
    exit;
}

// 4. Obtener todos los productos de MySQL
$stmt = $pdo->query("SELECT * FROM productos ORDER BY id DESC");
$productos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Control de Inventario</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f7f6; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        .form-inline { display: flex; gap: 10px; margin: 20px 0; }
        .form-inline input { padding: 8px; border: 1px solid #ccc; border-radius: 4px; flex: 1; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; color: white; text-decoration: none; display: inline-block; }
        .btn-add { background: #007bff; }
        .btn-edit { background: #ffc107; color: #212529; padding: 4px 8px; font-size: 0.8rem; }
        .btn-delete { background: #dc3545; padding: 4px 8px; font-size: 0.8rem; }
        .btn-logout { background: #6c757d; }
        .btn-close { background: #6c757d; margin-left: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #f8f9fa; }
        .actions { display: flex; gap: 5px; }

        /* Estilos del Modal */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: white; margin: 10% auto; padding: 20px; border-radius: 8px; width: 350px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .modal-content h3 { margin-top: 0; }
        .modal-content .form-group { margin-bottom: 12px; }
        .modal-content label { display: block; margin-bottom: 4px; font-size: 0.9rem; }
        .modal-content input { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .modal-buttons { display: flex; justify-content: flex-end; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Gestión de Inventario (MySQL)</h2>
            <div>
                <span>Bienvenido, <strong><?= htmlspecialchars($_SESSION['usuario']) ?></strong></span>
                <a href="logout.php" class="btn btn-logout" style="margin-left: 10px;">Cerrar Sesión</a>
            </div>
        </div>

        <!-- Formulario para agregar producto -->
        <form method="POST" class="form-inline">
            <input type="hidden" name="action" value="add">
            <input type="text" name="nombre" placeholder="Producto" required>
            <input type="number" name="cantidad" placeholder="Cantidad" min="1" required>
            <input type="number" step="0.01" name="precio" placeholder="Precio ($)" required>
            <button type="submit" class="btn btn-add">Agregar</button>
        </form>

        <!-- Tabla de productos -->
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr><td colspan="5" style="text-align:center;">No hay productos registrados en la base de datos.</td></tr>
                <?php else: ?>
                    <?php foreach ($productos as $item): ?>
                        <tr>
                            <td><?= $item['id'] ?></td>
                            <td><?= htmlspecialchars($item['nombre']) ?></td>
                            <td><?= $item['cantidad'] ?></td>
                            <td>$<?= number_format($item['precio'], 2) ?></td>
                            <td class="actions">
                                <button type="button" class="btn btn-edit" onclick="abrirModal(<?= $item['id'] ?>, '<?= htmlspecialchars($item['nombre'], ENT_QUOTES) ?>', <?= $item['cantidad'] ?>, <?= $item['precio'] ?>)">Editar</button>
                                <a href="?delete=<?= $item['id'] ?>" class="btn btn-delete" onclick="return confirm('¿Eliminar producto?')">Eliminar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal para editar producto -->
    <div id="modalEditar" class="modal">
        <div class="modal-content">
            <h3>Editar Producto</h3>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label>Nombre del Producto</label>
                    <input type="text" name="nombre" id="edit_nombre" required>
                </div>
                
                <div class="form-group">
                    <label>Cantidad</label>
                    <input type="number" name="cantidad" id="edit_cantidad" min="0" required>
                </div>
                
                <div class="form-group">
                    <label>Precio ($)</label>
                    <input type="number" step="0.01" name="precio" id="edit_precio" required>
                </div>

                <div class="modal-buttons">
                    <button type="submit" class="btn btn-add">Guardar</button>
                    <button type="button" class="btn btn-close" onclick="cerrarModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModal(id, nombre, cantidad, precio) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nombre').value = nombre;
            document.getElementById('edit_cantidad').value = cantidad;
            document.getElementById('edit_precio').value = precio;
            document.getElementById('modalEditar').style.display = 'block';
        }

        function cerrarModal() {
            document.getElementById('modalEditar').style.display = 'none';
        }

        // Cerrar modal al hacer clic fuera del contenido
        window.onclick = function(event) {
            var modal = document.getElementById('modalEditar');
            if (event.target == modal) {
                cerrarModal();
            }
        }
    </script>
</body>
</html>