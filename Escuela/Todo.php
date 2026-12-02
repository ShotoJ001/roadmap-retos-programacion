<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/config/conexion.php";

$usuariosTodo = $conexion->query("
    SELECT u.id, u.nombre_completo, u.usuario, COALESCE(p.nombre_puesto, 'Sin puesto') AS puesto, u.estatus, u.puede_ingresar
    FROM usuarios u
    LEFT JOIN puestos p ON u.id_puesto = p.id
    ORDER BY u.id ASC
");

$puestosTodo = $conexion->query("SELECT id, nombre_puesto, estatus, fecha_baja FROM puestos ORDER BY id ASC");

$profesoresTodo = $conexion->query("
    SELECT id, clave, CONCAT_WS(' ', nombre, apaterno, amaterno) AS nombre_completo, mail, tel, estatus
    FROM profesores
    ORDER BY id ASC
");

$alumnosTodo = $conexion->query("
    SELECT id, matricula, CONCAT_WS(' ', nombre, apaterno, amaterno) AS nombre_completo, mail, tel, estatus
    FROM alumnos
    ORDER BY id ASC
");

$gruposTodo = $conexion->query("SELECT id, clave_grupo, nombre_grupo, turno, estatus FROM grupos ORDER BY id ASC");

$materiasTodo = $conexion->query("SELECT id, clave_mat, nombre_mat, creditos, estatus FROM materias ORDER BY id ASC");

$unidadesTodo = $conexion->query("SELECT id, nombre_unidad, estatus FROM unidades ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registros del Sistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand fw-semibold" href="index.php">Control Escolar</a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-light btn-sm">Panel</a>
            <a href="inicio.php" class="btn btn-outline-light btn-sm">Inicio</a>
        </div>
    </div>
</nav>

<div class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="mb-0 fw-bold">Registros del Sistema</h4>
        <div class="d-flex flex-wrap gap-2">
            <a href="formularios/alta.php?tipo=usuario" class="btn btn-primary btn-sm">+ Usuario</a>
            <a href="formularios/alta.php?tipo=profesor" class="btn btn-primary btn-sm">+ Profesor</a>
            <a href="formularios/alta.php?tipo=alumno" class="btn btn-primary btn-sm">+ Alumno</a>
            <a href="formularios/alta.php?tipo=grupo" class="btn btn-primary btn-sm">+ Grupo</a>
            <a href="formularios/alta.php?tipo=materia" class="btn btn-primary btn-sm">+ Materia</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Usuarios registrados</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>ID</th><th>Nombre Completo</th><th>Usuario</th><th>Puesto</th><th>Acceso</th><th>Estatus</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($r = $usuariosTodo->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$r['id'] ?></td>
                            <td><?= htmlspecialchars($r['nombre_completo']) ?></td>
                            <td><?= htmlspecialchars($r['usuario']) ?></td>
                            <td><?= htmlspecialchars($r['puesto']) ?></td>
                            <td><?= ((int)$r['puede_ingresar'] === 1) ? 'puede ingresar' : 'no ingresa' ?></td>
                            <td><span class="badge <?= $r['estatus'] === 'Activo' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars($r['estatus']) ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Puestos registrados</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>ID</th><th>Puesto</th><th>Estatus</th><th>Fecha de Baja</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($r = $puestosTodo->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$r['id'] ?></td>
                            <td><?= htmlspecialchars($r['nombre_puesto']) ?></td>
                            <td><span class="badge <?= $r['estatus'] === 'Activo' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars($r['estatus']) ?></span></td>
                            <td><?= htmlspecialchars($r['fecha_baja'] ?? '-') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Profesores registrados</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>ID</th><th>Clave</th><th>Nombre Completo</th><th>Correo</th><th>Teléfono</th><th>Estatus</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($r = $profesoresTodo->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$r['id'] ?></td>
                            <td><?= htmlspecialchars($r['clave']) ?></td>
                            <td><?= htmlspecialchars($r['nombre_completo']) ?></td>
                            <td><?= htmlspecialchars($r['mail']) ?></td>
                            <td><?= htmlspecialchars($r['tel']) ?></td>
                            <td><span class="badge <?= $r['estatus'] === 'Activo' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars($r['estatus']) ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Alumnos registrados</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>ID</th><th>Matrícula</th><th>Nombre Completo</th><th>Correo</th><th>Teléfono</th><th>Estatus</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($r = $alumnosTodo->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$r['id'] ?></td>
                            <td><?= htmlspecialchars($r['matricula']) ?></td>
                            <td><?= htmlspecialchars($r['nombre_completo']) ?></td>
                            <td><?= htmlspecialchars($r['mail']) ?></td>
                            <td><?= htmlspecialchars($r['tel']) ?></td>
                            <td><span class="badge <?= $r['estatus'] === 'Activo' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars($r['estatus']) ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold">Grupos registrados</div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>Clave</th><th>Grupo</th><th>Turno</th></tr></thead>
                        <tbody>
                            <?php while ($r = $gruposTodo->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['clave_grupo']) ?></td>
                                <td><?= htmlspecialchars($r['nombre_grupo']) ?></td>
                                <td><?= htmlspecialchars($r['turno']) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold">Materias registradas</div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>Clave</th><th>Materia</th><th>Créd.</th></tr></thead>
                        <tbody>
                            <?php while ($r = $materiasTodo->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['clave_mat']) ?></td>
                                <td><?= htmlspecialchars($r['nombre_mat']) ?></td>
                                <td><?= (int)$r['creditos'] ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold">Unidades registradas</div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>ID</th><th>Unidad</th><th>Estatus</th></tr></thead>
                        <tbody>
                            <?php while ($r = $unidadesTodo->fetch_assoc()): ?>
                            <tr>
                                <td><?= (int)$r['id'] ?></td>
                                <td><?= htmlspecialchars($r['nombre_unidad']) ?></td>
                                <td><?= htmlspecialchars($r['estatus']) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="module" src="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>