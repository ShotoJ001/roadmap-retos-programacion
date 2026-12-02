<?php
require_once __DIR__ . "/../config/conexion.php";

if (isset($_GET['baja'])) {
    $id = (int)$_GET['baja'];
    $stmt = $conexion->prepare("UPDATE puestos SET estatus = 'Inactivo', fecha_baja = NOW() WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: ../crudregistro/CrudPuesto.php");
    exit;
}

if (isset($_GET['alta'])) {
    $id = (int)$_GET['alta'];
    $stmt = $conexion->prepare("UPDATE puestos SET estatus = 'Activo', fecha_baja = NULL WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: bajaPuesto.php");
    exit;
}

if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    $stmt = $conexion->prepare("DELETE FROM puestos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: bajaPuesto.php");
    exit;
}

$lista = $conexion->query("SELECT * FROM puestos WHERE estatus = 'Inactivo' ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Bajas de Puestos</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">
<?php include __DIR__ . "/../navBar/navbar.php"; ?>
<div class="container mt-4">
    <div class="card shadow border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Puestos Dados de Baja</h5>
            <a href="../crudregistro/CrudPuesto.php" class="btn btn-secondary btn-sm">Regresar</a>
        </div>
        <div class="card-body">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Puesto</th>
                        <th>Estatus</th>
                        <th>Fecha de Baja</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = $lista->fetch_assoc()): ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= htmlspecialchars($r['nombre_puesto']) ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($r['estatus']) ?></span></td>
                        <td><?= htmlspecialchars($r['fecha_baja'] ?? '') ?></td>
                        <td>
                            <a href="bajaPuesto.php?alta=<?= $r['id'] ?>" class="btn btn-success btn-sm" title="Dar de alta" onclick="return confirm('¿Deseas dar de alta este puesto?');"><i class="bi bi-check-lg"></i></a>
                            <a href="bajaPuesto.php?eliminar=<?= $r['id'] ?>" class="btn btn-danger btn-sm" title="Eliminar" onclick="return confirm('¿Deseas eliminar definitivamente este puesto?');"><i class="bi bi-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>