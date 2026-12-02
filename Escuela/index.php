<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/config/conexion.php";

if (empty($_SESSION['id_usuario']) && empty($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$idUsuarioLogueado = (int)($_SESSION['id_usuario'] ?? $_SESSION['id'] ?? 0);

$idUsuarioSesion = $idUsuarioLogueado;
$nombrePuestoSesion = mb_strtolower(trim((string)($_SESSION['puesto'] ?? $_SESSION['nombre_puesto'] ?? $_SESSION['rol'] ?? '')), 'UTF-8');

$usuarioActual = null;
if ($idUsuarioSesion > 0) {
    $stmtU = $conexion->prepare("SELECT u.*, p.nombre_puesto FROM usuarios u LEFT JOIN puestos p ON u.id_puesto = p.id WHERE u.id = ? LIMIT 1");
    $stmtU->bind_param("i", $idUsuarioSesion);
    $stmtU->execute();
    $resU = $stmtU->get_result();
    if ($resU && $resU->num_rows > 0) {
        $usuarioActual = $resU->fetch_assoc();
        $nombrePuestoSesion = mb_strtolower(trim((string)($usuarioActual['nombre_puesto'] ?? $nombrePuestoSesion)), 'UTF-8');
    }
}

$rolRealUsuario = 'admin';
if ($idUsuarioLogueado === 7 || (int)($usuarioActual['id_puesto'] ?? 0) === 4 || str_contains($nombrePuestoSesion, 'alumno')) {
    $rolRealUsuario = 'alumno';
} elseif ($idUsuarioLogueado === 9 || (int)($usuarioActual['id_puesto'] ?? 0) === 2 || str_contains($nombrePuestoSesion, 'docente') || str_contains($nombrePuestoSesion, 'profesor')) {
    $rolRealUsuario = 'docente';
}

$rolActivo = $rolRealUsuario;
if ($rolRealUsuario === 'admin' && isset($_GET['rol']) && in_array($_GET['rol'], ['admin', 'docente', 'alumno'], true)) {
    $rolActivo = $_GET['rol'];
    $_SESSION['rol_preview'] = $rolActivo;
}

if (isset($_GET['id_profesor']) && $rolRealUsuario === 'admin') {
    $_SESSION['id_profesor'] = (int)$_GET['id_profesor'];
}
if (isset($_GET['id_alumno']) && $rolRealUsuario === 'admin') {
    $_SESSION['id_alumno'] = (int)$_GET['id_alumno'];
}

$tienePuedeIngresar = false;
$chkCol = $conexion->query("SHOW COLUMNS FROM `usuarios` LIKE 'puede_ingresar'");
if ($chkCol && $chkCol->num_rows > 0) {
    $tienePuedeIngresar = true;
}

$alertaAdmin = "";

if ($rolActivo === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $accionAdmin = $_POST['accion_admin'] ?? '';

    if ($accionAdmin === 'guardar_fila_usuario') {
        $idEdit = (int)($_POST['id_usuario'] ?? 0);
        $puestoEdit = (int)($_POST['id_puesto'] ?? 0);
        $estatusEdit = ($_POST['estatus'] ?? 'Activo') === 'Inactivo' ? 'Inactivo' : 'Activo';
        $puedeIngresarEdit = isset($_POST['puede_ingresar']) ? 1 : 0;
        $passNueva = trim((string)($_POST['password'] ?? ''));

        if ($idEdit > 0 && $puestoEdit > 0) {
            if ($passNueva !== '') {
                $passSha1 = sha1($passNueva);
                if ($tienePuedeIngresar) {
                    $stmt = $conexion->prepare("UPDATE usuarios SET id_puesto = ?, password = ?, estatus = ?, puede_ingresar = ? WHERE id = ?");
                    $stmt->bind_param("issii", $puestoEdit, $passSha1, $estatusEdit, $puedeIngresarEdit, $idEdit);
                } else {
                    $stmt = $conexion->prepare("UPDATE usuarios SET id_puesto = ?, password = ?, estatus = ? WHERE id = ?");
                    $stmt->bind_param("issi", $puestoEdit, $passSha1, $estatusEdit, $idEdit);
                }
            } else {
                if ($tienePuedeIngresar) {
                    $stmt = $conexion->prepare("UPDATE usuarios SET id_puesto = ?, estatus = ?, puede_ingresar = ? WHERE id = ?");
                    $stmt->bind_param("isii", $puestoEdit, $estatusEdit, $puedeIngresarEdit, $idEdit);
                } else {
                    $stmt = $conexion->prepare("UPDATE usuarios SET id_puesto = ?, estatus = ? WHERE id = ?");
                    $stmt->bind_param("isi", $puestoEdit, $estatusEdit, $idEdit);
                }
            }
            if ($stmt->execute()) {
                header("Location: index.php?rol=admin&msg=guardado");
                exit;
            }
            $alertaAdmin = '<div class="alert alert-danger">No se pudo guardar el usuario.</div>';
        }
    } elseif ($accionAdmin === 'eliminar_usuario') {
        $idDel = (int)($_POST['id_usuario'] ?? 0);
        if ($idDel > 0) {
            $stmt = $conexion->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->bind_param("i", $idDel);
            if ($stmt->execute()) {
                header("Location: index.php?rol=admin&msg=eliminado");
                exit;
            }
            $alertaAdmin = '<div class="alert alert-danger">No se pudo eliminar el usuario.</div>';
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'guardado') {
        $alertaAdmin = '<div class="alert alert-success alert-dismissible fade show" role="alert">Cambios del usuario guardados correctamente.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } elseif ($_GET['msg'] === 'eliminado') {
        $alertaAdmin = '<div class="alert alert-warning alert-dismissible fade show" role="alert">Usuario eliminado correctamente.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

/* 1. ADMINISTRADOR */
$listaUsuarios = [];
$puestosCatalogo = [];
if ($rolActivo === 'admin') {
    $resP = $conexion->query("SELECT id, nombre_puesto FROM puestos ORDER BY id ASC");
    if ($resP) {
        while ($rowP = $resP->fetch_assoc()) {
            $puestosCatalogo[] = $rowP;
        }
    }
    $resUList = $conexion->query("SELECT u.id, u.nombre_completo, u.usuario, u.password, u.id_puesto, u.estatus" . ($tienePuedeIngresar ? ", u.puede_ingresar" : "") . ", p.nombre_puesto FROM usuarios u LEFT JOIN puestos p ON u.id_puesto = p.id ORDER BY u.id ASC");
    if ($resUList) {
        while ($rowU = $resUList->fetch_assoc()) {
            $listaUsuarios[] = $rowU;
        }
    }
}

/* 2. DOCENTE */
$idProfesorActivo = 0;
if ($rolActivo === 'docente') {
    if ($idUsuarioLogueado === 9) {
        $idProfesorActivo = 1;
    } else {
        $idProfesorActivo = (int)($_SESSION['id_profesor'] ?? 0);
        if ($idProfesorActivo <= 0 && $usuarioActual) {
            $stmtBuscaProf = $conexion->prepare("SELECT id FROM profesores WHERE LOWER(clave) = LOWER(?) OR TRIM(CONCAT_WS(' ', nombre, apaterno, amaterno)) = TRIM(?) LIMIT 1");
            $stmtBuscaProf->bind_param("ss", $usuarioActual['usuario'], $usuarioActual['nombre_completo']);
            $stmtBuscaProf->execute();
            $rBuscaProf = $stmtBuscaProf->get_result();
            if ($rBuscaProf && $rBuscaProf->num_rows > 0) {
                $idProfesorActivo = (int)$rBuscaProf->fetch_assoc()['id'];
            }
        }
        if ($idProfesorActivo <= 0) {
            $idProfesorActivo = 1;
        }
    }
    $_SESSION['id_profesor'] = $idProfesorActivo;
}

/* 3. ALUMNO */
$idAlumnoActivo = 0;
$datosAlumno = null;
$calificacionesAlumno = [];
$promedioAlumno = 0.00;

if ($rolActivo === 'alumno') {
    if ($idUsuarioLogueado === 7) {
        $idAlumnoActivo = 2;
    } else {
        $idAlumnoActivo = (int)($_SESSION['id_alumno'] ?? 0);
        if ($idAlumnoActivo <= 0 && $usuarioActual) {
            $stmtBuscaAl = $conexion->prepare("SELECT id FROM alumnos WHERE LOWER(matricula) = LOWER(?) OR TRIM(CONCAT_WS(' ', nombre, apaterno, amaterno)) = TRIM(?) LIMIT 1");
            $stmtBuscaAl->bind_param("ss", $usuarioActual['usuario'], $usuarioActual['nombre_completo']);
            $stmtBuscaAl->execute();
            $rBuscaAl = $stmtBuscaAl->get_result();
            if ($rBuscaAl && $rBuscaAl->num_rows > 0) {
                $idAlumnoActivo = (int)$rBuscaAl->fetch_assoc()['id'];
            }
        }
        if ($idAlumnoActivo <= 0) {
            $idAlumnoActivo = 2;
        }
    }

    if ($idAlumnoActivo > 0) {
        $stmtA = $conexion->prepare("SELECT id, matricula, nombre, apaterno, amaterno, estatus FROM alumnos WHERE id = ? LIMIT 1");
        $stmtA->bind_param("i", $idAlumnoActivo);
        $stmtA->execute();
        $rA = $stmtA->get_result();
        if ($rA && $rA->num_rows > 0) {
            $datosAlumno = $rA->fetch_assoc();
        }

        $stmtCal = $conexion->prepare("
            SELECT
                id_calificacion,
                id_alumno,
                id_materia,
                CONCAT(clave_mat, ' - ', materia) AS materia_desc,
                unidad,
                profesor,
                calificacion,
                promedio_alumno
            FROM v_reporte_alumno
            WHERE id_alumno = ?
            ORDER BY id_calificacion ASC
        ");
        $stmtCal->bind_param("i", $idAlumnoActivo);
        $stmtCal->execute();
        $rCal = $stmtCal->get_result();
        $sumaCal = 0.0;
        $contCal = 0;
        if ($rCal) {
            while ($rowC = $rCal->fetch_assoc()) {
                $calificacionesAlumno[] = $rowC;
                if ($rowC['calificacion'] !== null) {
                    $sumaCal += (float)$rowC['calificacion'];
                    $contCal++;
                    $promedioAlumno = (float)$rowC['promedio_alumno'];
                }
            }
        }
        if ($contCal > 0 && $promedioAlumno === 0.0) {
            $promedioAlumno = round($sumaCal / $contCal, 2);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Escolar - Inicio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        .pass-mask {
            font-family: monospace;
            letter-spacing: 1px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #fff !important;
            }
        }
    </style>
</head>
<body class="bg-light">

<?php if ($rolActivo === 'admin'): ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark no-print">
        <div class="container-fluid">
            <a class="navbar-brand fw-semibold" href="index.php?rol=admin">Control Escolar</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navAdmin">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navAdmin">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Catalogo</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="crudregistro/CrudAlumno.php">Alumnos</a></li>
                            <li><a class="dropdown-item" href="crudregistro/CrudProfesor.php">Profesores</a></li>
                            <li><a class="dropdown-item" href="crudregistro/CrudGrupo.php">Grupos</a></li>
                            <li><a class="dropdown-item" href="crudregistro/CrudMateria.php">Materias</a></li>
                            <li><a class="dropdown-item" href="crudregistro/CrudUnidad.php">Unidades</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="crudregistro/CrudPuesto.php">Puestos</a></li>
                            <li><a class="dropdown-item" href="crudregistro/CrudUsuario.php">Usuarios</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Procesos</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="procesos/inscripcion_grupo.php">Inscripcion a Grupos</a></li>
                            <li><a class="dropdown-item" href="procesos/asignacion_materia.php">Asignacion de Materias</a></li>
                            <li><a class="dropdown-item" href="procesos/captura_calificaciones.php">Captura de Calificaciones</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Reportes</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="reportes/rep_alumnos.php">Alumnos</a></li>
                            <li><a class="dropdown-item" href="reportes/rep_boleta.php">Boleta</a></li>
                            <li><a class="dropdown-item" href="reportes/rep_calificaciones.php">Calificaciones</a></li>
                            <li><a class="dropdown-item" href="reportes/rep_grupos.php">Grupos</a></li>
                            <li><a class="dropdown-item" href="reportes/rep_materias.php">Materia</a></li>
                            <li><a class="dropdown-item" href="reportes/rep_profesores.php">Profesores</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="reportes/rep_unidad.php">Unidad</a></li>
                        </ul>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary">Administrador</span>
                    <a href="index.php?rol=docente" class="btn btn-outline-light btn-sm">Docente</a>
                    <a href="index.php?rol=alumno" class="btn btn-outline-light btn-sm">Alumno</a>
                    <a href="login.php?logout=1" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <?= $alertaAdmin ?>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="mb-0 fw-bold">Lista de Usuarios</h4>
                    <a href="formularios/alta.php?tipo=usuario" class="btn btn-success btn-sm">Nuevo Usuario</a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Nombre Completo</th>
                                <th>Usuario</th>
                                <th>Puesto</th>
                                <th>Contraseña</th>
                                <th>Estado</th>
                                <th>Estatus</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($listaUsuarios as $u):
                                $rowId = (int)$u['id'];
                                $puedeIngresarVal = $tienePuedeIngresar
                                    ? ((int)$u['puede_ingresar'] === 1)
                                    : ($u['estatus'] === 'Activo');
                                $estatusVal = ($u['estatus'] === 'Inactivo') ? 'Inactivo' : 'Activo';
                            ?>
                            <tr>
                                <form method="POST" action="index.php?rol=admin">
                                    <input type="hidden" name="accion_admin" value="guardar_fila_usuario">
                                    <input type="hidden" name="id_usuario" value="<?= $rowId ?>">

                                    <td><?= $rowId ?></td>
                                    <td><?= htmlspecialchars($u['nombre_completo']) ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($u['usuario']) ?></td>
                                    <td>
                                        <select name="id_puesto" class="form-select form-select-sm" style="min-width: 170px;">
                                            <?php foreach ($puestosCatalogo as $pc): ?>
                                                <option value="<?= (int)$pc['id'] ?>" <?= (int)$u['id_puesto'] === (int)$pc['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($pc['nombre_puesto']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td style="min-width: 230px;">
                                        <div class="input-group input-group-sm">
                                            <input type="password"
                                                   name="password"
                                                   id="pass_<?= $rowId ?>"
                                                   class="form-control pass-mask"
                                                   value="<?= htmlspecialchars($u['password']) ?>"
                                                   placeholder="Nueva contraseña (opcional)">
                                            <button class="btn btn-outline-secondary"
                                                    type="button"
                                                    onclick="togglePass(<?= $rowId ?>, this)"
                                                    title="Mostrar / ocultar contraseña">
                                                <i class="bi bi-eye-slash"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td style="min-width: 135px;">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   role="switch"
                                                   id="estado_<?= $rowId ?>"
                                                   name="puede_ingresar"
                                                   value="1"
                                                   <?= $puedeIngresarVal ? 'checked' : '' ?>
                                                   onchange="actualizarLabelEstado(<?= $rowId ?>)">
                                            <label class="form-check-label small" id="lbl_estado_<?= $rowId ?>" for="estado_<?= $rowId ?>">
                                                <?= $puedeIngresarVal ? 'puede ingresar' : 'no ingresa' ?>
                                            </label>
                                        </div>
                                    </td>
                                    <td style="min-width: 115px;">
                                        <select name="estatus" class="form-select form-select-sm">
                                            <option value="Activo" <?= $estatusVal === 'Activo' ? 'selected' : '' ?>>Activo</option>
                                            <option value="Inactivo" <?= $estatusVal === 'Inactivo' ? 'selected' : '' ?>>Inactivo</option>
                                        </select>
                                    </td>
                                    <td class="text-nowrap">
                                        <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                                        <a href="formularios/modificar.php?tipo=usuario&id=<?= $rowId ?>" class="btn btn-success btn-sm">Editar</a>
                                        <button type="submit"
                                                name="accion_admin"
                                                value="eliminar_usuario"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('¿Deseas eliminar este usuario?');">
                                            Eliminar
                                        </button>
                                    </td>
                                </form>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($rolActivo === 'docente'): ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark no-print">
        <div class="container-fluid">
            <a class="navbar-brand fw-semibold" href="index.php?rol=docente&id_profesor=<?= $idProfesorActivo ?>">
                Docente
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navDocente">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navDocente">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="reportes/rep_grupos.php?id_profesor=<?= $idProfesorActivo ?>&from=docente">Grupo que fue asignado</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="procesos/captura_calificaciones.php?id_profesor=<?= $idProfesorActivo ?>&from=docente">Captura de calificaciones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reportes/rep_alumnos.php?id_profesor=<?= $idProfesorActivo ?>&from=docente">Reporte de alumnos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reportes/rep_calificaciones.php?id_profesor=<?= $idProfesorActivo ?>&from=docente">Calificaciones</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="index.php?rol=docente&id_profesor=<?= $idProfesorActivo ?>" class="btn btn-outline-light btn-sm">Retroceder</a>
                    <a href="login.php?logout=1" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
                </div>
            </div>
        </div>
    </nav>
    <div style="background:#ffffff;min-height:85vh;"></div>

<?php else: ?>
    <body style="background:#ffffff;">
    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0 fw-bold">Portal del Alumno</h3>
            <a href="login.php?logout=1" class="btn btn-outline-secondary btn-sm no-print">Cerrar sesión</a>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="text-muted small">ID Alumno: <?= $idAlumnoActivo ?></div>
                <div class="fw-bold fs-5 mb-2">
                    <?= htmlspecialchars(($datosAlumno['matricula'] ?? '') . ' - ' . trim(($datosAlumno['nombre'] ?? '') . ' ' . ($datosAlumno['apaterno'] ?? '') . ' ' . ($datosAlumno['amaterno'] ?? ''))) ?>
                </div>

                <div class="text-muted small">Estatus</div>
                <div class="mb-2">
                    <span class="badge <?= ($datosAlumno['estatus'] ?? 'Activo') === 'Activo' ? 'bg-success' : 'bg-secondary' ?>">
                        <?= htmlspecialchars($datosAlumno['estatus'] ?? 'Activo') ?>
                    </span>
                </div>

                <div class="text-muted small">Promedio General</div>
                <div class="fw-bold fs-4"><?= number_format($promedioAlumno, 2) ?></div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>ID Calificación</th>
                                <th>ID Alumno</th>
                                <th>ID Materia</th>
                                <th>Materia</th>
                                <th>Unidad</th>
                                <th>Profesor</th>
                                <th>Calificación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($calificacionesAlumno)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-3">No hay calificaciones registradas para este alumno.</td></tr>
                            <?php else: ?>
                                <?php foreach ($calificacionesAlumno as $cRow): ?>
                                <tr>
                                    <td><?= (int)$cRow['id_calificacion'] ?></td>
                                    <td><?= (int)$cRow['id_alumno'] ?></td>
                                    <td><?= (int)$cRow['id_materia'] ?></td>
                                    <td><?= htmlspecialchars($cRow['materia_desc']) ?></td>
                                    <td><?= htmlspecialchars($cRow['unidad']) ?></td>
                                    <td><?= htmlspecialchars($cRow['profesor']) ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($cRow['calificacion']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <button type="button" class="btn btn-primary btn-sm no-print" onclick="window.print()">
            <i class="bi bi-printer"></i> Imprimir
        </button>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePass(id, btn) {
    const input = document.getElementById('pass_' + id);
    const icon = btn.querySelector('i');
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        input.classList.remove('pass-mask');
        if (icon) {
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    } else {
        input.type = 'password';
        input.classList.add('pass-mask');
        if (icon) {
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        }
    }
}

function actualizarLabelEstado(id) {
    const chk = document.getElementById('estado_' + id);
    const lbl = document.getElementById('lbl_estado_' + id);
    if (chk && lbl) {
        lbl.textContent = chk.checked ? 'puede ingresar' : 'no ingresa';
    }
}
</script>
</body>
</html>