<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/config/conexion.php";

$errorLogin = "";
$mensajeModal = "";

if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
    header("Location: login.php?cerrada=1");
    exit;
}

if (!empty($_SESSION['id_usuario']) && !isset($_GET['forzar'])) {
    $idSes = (int)$_SESSION['id_usuario'];
    if ($idSes === 7 || ($_SESSION['rol'] ?? '') === 'alumno') {
        $idAl = (int)($_SESSION['id_alumno'] ?? ($idSes === 7 ? 2 : 0));
        header("Location: index.php?rol=alumno" . ($idAl > 0 ? "&id_alumno=" . $idAl : ""));
        exit;
    } elseif ($idSes === 9 || ($_SESSION['rol'] ?? '') === 'docente') {
        $idPr = (int)($_SESSION['id_profesor'] ?? ($idSes === 9 ? 1 : 0));
        header("Location: index.php?rol=docente" . ($idPr > 0 ? "&id_profesor=" . $idPr : ""));
        exit;
    } else {
        header("Location: index.php?rol=admin");
        exit;
    }
}

$tienePuedeIngresar = false;
$chkCol = $conexion->query("SHOW COLUMNS FROM `usuarios` LIKE 'puede_ingresar'");
if ($chkCol && $chkCol->num_rows > 0) {
    $tienePuedeIngresar = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? 'login';

    if ($accion === 'recuperar') {
        $usuarioRec = trim((string)($_POST['usuario_recuperar'] ?? ''));
        $nuevaPass  = trim((string)($_POST['nueva_password'] ?? ''));

        if ($usuarioRec === '' || strlen($nuevaPass) < 4) {
            $mensajeModal = '<div class="alert alert-warning py-2 small mb-0">Ingresa un usuario válido y una contraseña de al menos 4 caracteres.</div>';
        } else {
            $stmtChk = $conexion->prepare("SELECT id FROM usuarios WHERE LOWER(TRIM(usuario)) = LOWER(TRIM(?)) OR CAST(id AS CHAR) = TRIM(?) LIMIT 1");
            $stmtChk->bind_param("ss", $usuarioRec, $usuarioRec);
            $stmtChk->execute();
            $resChk = $stmtChk->get_result();

            if ($resChk && $resChk->num_rows > 0) {
                $filaRec = $resChk->fetch_assoc();
                $idRec = (int)$filaRec['id'];
                $hashNueva = sha1($nuevaPass);
                $stmtUpd = $conexion->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
                $stmtUpd->bind_param("si", $hashNueva, $idRec);
                if ($stmtUpd->execute()) {
                    $mensajeModal = '<div class="alert alert-success py-2 small mb-0">Contraseña actualizada. Ya puedes iniciar sesión.</div>';
                } else {
                    $mensajeModal = '<div class="alert alert-danger py-2 small mb-0">No se pudo actualizar la contraseña.</div>';
                }
            } else {
                $mensajeModal = '<div class="alert alert-danger py-2 small mb-0">No se encontró ese usuario.</div>';
            }
        }
    } else {
        $usuarioInput = trim((string)($_POST['usuario'] ?? ''));
        $passInput    = (string)($_POST['password'] ?? '');
        $recordarme   = isset($_POST['recordarme']);

        if ($usuarioInput === '' || trim($passInput) === '') {
            $errorLogin = "Ingresa tu usuario y contraseña.";
        } else {
            $sqlLogin = "
                SELECT u.id, u.nombre_completo, u.usuario, u.password, u.id_puesto, u.estatus" .
                ($tienePuedeIngresar ? ", u.puede_ingresar" : "") .
                ", p.nombre_puesto
                FROM usuarios u
                LEFT JOIN puestos p ON u.id_puesto = p.id
                WHERE LOWER(TRIM(u.usuario)) = LOWER(TRIM(?)) OR CAST(u.id AS CHAR) = TRIM(?)
                LIMIT 1
            ";
            $stmt = $conexion->prepare($sqlLogin);
            $stmt->bind_param("ss", $usuarioInput, $usuarioInput);
            $stmt->execute();
            $res = $stmt->get_result();
            $u = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;

            $passValida = false;
            if ($u) {
                $passBd = trim((string)$u['password']);
                $passTrim = trim($passInput);
                $sha1Orig = sha1($passInput);
                $sha1Trim = sha1($passTrim);

                if (
                    hash_equals(strtolower($passBd), strtolower($sha1Orig)) ||
                    hash_equals(strtolower($passBd), strtolower($sha1Trim)) ||
                    hash_equals($passBd, $passInput) ||
                    hash_equals($passBd, $passTrim) ||
                    (strlen($passBd) === 32 && (hash_equals(strtolower($passBd), md5($passInput)) || hash_equals(strtolower($passBd), md5($passTrim)))) ||
                    ((str_starts_with($passBd, '$2y$') || str_starts_with($passBd, '$2a$')) && (password_verify($passInput, $passBd) || password_verify($passTrim, $passBd)))
                ) {
                    $passValida = true;
                }
            }

            $puedeEntrar = $tienePuedeIngresar ? ((int)($u['puede_ingresar'] ?? 1) === 1) : true;

            if (!$u || !$passValida) {
                $errorLogin = "Usuario o contraseña incorrectos.";
            } elseif (strtolower(trim((string)($u['estatus'] ?? 'Activo'))) !== 'activo' || !$puedeEntrar) {
                $errorLogin = "Tu cuenta no tiene permiso para ingresar o está inactiva.";
            } else {
                session_regenerate_id(true);
                $_SESSION = [];

                $idUsuarioCrud = (int)$u['id'];
                $puestoTexto   = trim((string)($u['nombre_puesto'] ?? ''));
                $puestoLower   = mb_strtolower($puestoTexto, 'UTF-8');

                if ($idUsuarioCrud === 7 || (int)$u['id_puesto'] === 4 || str_contains($puestoLower, 'alumno')) {
                    $rol = 'alumno';
                } elseif ($idUsuarioCrud === 9 || (int)$u['id_puesto'] === 2 || str_contains($puestoLower, 'docente') || str_contains($puestoLower, 'profesor')) {
                    $rol = 'docente';
                } else {
                    $rol = 'admin';
                }

                $_SESSION['id_usuario']      = $idUsuarioCrud;
                $_SESSION['id']              = $idUsuarioCrud;
                $_SESSION['usuario']         = $u['usuario'];
                $_SESSION['nombre_completo'] = $u['nombre_completo'];
                $_SESSION['id_puesto']       = (int)$u['id_puesto'];
                $_SESSION['puesto']          = $puestoTexto;
                $_SESSION['rol']             = $rol;
                $_SESSION['rol_preview']     = $rol;

                if ($idUsuarioCrud === 7) {
                    $_SESSION['id_alumno'] = 2;
                } elseif ($idUsuarioCrud === 9) {
                    $_SESSION['id_profesor'] = 1;
                }

                if ($rol === 'alumno') {
                    $stmtAl = $conexion->prepare("
                        SELECT id FROM alumnos
                        WHERE LOWER(TRIM(matricula)) = LOWER(TRIM(?))
                           OR LOWER(TRIM(CONCAT_WS(' ', nombre, apaterno, amaterno))) = LOWER(TRIM(?))
                        LIMIT 1
                    ");
                    $stmtAl->bind_param("ss", $u['usuario'], $u['nombre_completo']);
                    $stmtAl->execute();
                    $rAl = $stmtAl->get_result();
                    if ($rAl && $rAl->num_rows > 0) {
                        $_SESSION['id_alumno'] = (int)$rAl->fetch_assoc()['id'];
                    } elseif (empty($_SESSION['id_alumno'])) {
                        $_SESSION['id_alumno'] = 2;
                    }
                } elseif ($rol === 'docente') {
                    $stmtPr = $conexion->prepare("
                        SELECT id FROM profesores
                        WHERE LOWER(TRIM(clave)) = LOWER(TRIM(?))
                           OR LOWER(TRIM(CONCAT_WS(' ', nombre, apaterno, amaterno))) = LOWER(TRIM(?))
                        LIMIT 1
                    ");
                    $stmtPr->bind_param("ss", $u['usuario'], $u['nombre_completo']);
                    $stmtPr->execute();
                    $rPr = $stmtPr->get_result();
                    if ($rPr && $rPr->num_rows > 0) {
                        $_SESSION['id_profesor'] = (int)$rPr->fetch_assoc()['id'];
                    } elseif (empty($_SESSION['id_profesor'])) {
                        $_SESSION['id_profesor'] = 1;
                    }
                }

                if ($recordarme) {
                    setcookie('escuela_usuario', $u['usuario'], time() + (86400 * 30), '/', '', false, true);
                } else {
                    setcookie('escuela_usuario', '', time() - 3600, '/');
                }

                if ($rol === 'alumno') {
                    header("Location: index.php?rol=alumno&id_alumno=" . (int)$_SESSION['id_alumno']);
                    exit;
                } elseif ($rol === 'docente') {
                    header("Location: index.php?rol=docente&id_profesor=" . (int)$_SESSION['id_profesor']);
                    exit;
                } else {
                    header("Location: index.php?rol=admin");
                    exit;
                }
            }
        }
    }
}

$usuarioRecordado = $_COOKIE['escuela_usuario'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        html, body {
            height: 100%;
            margin: 0;
        }
        body.login-bg {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
            color: #111827;
            padding: 20px;
        }
        .login-box {
            width: 100%;
            max-width: 390px;
        }
        .avatar-circle {
            width: 112px;
            height: 112px;
            border-radius: 50%;
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 28px;
            color: #374151;
            font-size: 64px;
        }
        .field-wrap {
            display: flex;
            align-items: center;
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            border-radius: 2px;
            height: 46px;
            margin-bottom: 14px;
            overflow: hidden;
        }
        .field-icon {
            width: 46px;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #16325b;
            font-size: 17px;
            flex-shrink: 0;
        }
        .field-input {
            border: 0;
            background: transparent;
            width: 100%;
            height: 100%;
            padding: 0 12px 0 4px;
            color: #1f2937;
            font-size: 15px;
            outline: none;
        }
        .field-input::placeholder {
            color: #6b7280;
        }
        .meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            font-size: 12px;
            color: #374151;
        }
        .meta-row .form-check-input {
            width: 14px;
            height: 14px;
            margin-top: 0;
            margin-right: 6px;
            background-color: #ffffff;
            border: 1px solid #6b7280;
            border-radius: 2px;
        }
        .meta-row .form-check-input:checked {
            background-color: #16325b;
            border-color: #16325b;
        }
        .forgot-link {
            color: #374151;
            font-style: italic;
            text-decoration: none;
            font-size: 12px;
        }
        .forgot-link:hover {
            color: #111827;
            text-decoration: underline;
        }
        .btn-login-submit {
            display: block;
            width: 195px;
            margin: 0 auto;
            height: 44px;
            border: 0;
            border-radius: 2px;
            background: #16325b;
            color: #ffffff;
            font-size: 13px;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: background-color 0.2s ease;
        }
        .btn-login-submit:hover {
            background: #0f2342;
            color: #ffffff;
        }
    </style>
</head>
<body class="login-bg">

<div class="login-box">
    <div class="avatar-circle">
        <i class="bi bi-person-fill"></i>
    </div>

    <?php if (isset($_GET['cerrada'])): ?>
        <div class="alert alert-info py-2 small text-center mb-3">Sesión cerrada correctamente.</div>
    <?php endif; ?>

    <?php if ($errorLogin !== ""): ?>
        <div class="alert alert-danger py-2 small text-center mb-3"><?= htmlspecialchars($errorLogin) ?></div>
    <?php endif; ?>

    <?php if ($mensajeModal !== ""): ?>
        <div class="mb-3"><?= $mensajeModal ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" autocomplete="off">
        <input type="hidden" name="accion" value="login">

        <div class="field-wrap">
            <span class="field-icon"><i class="bi bi-person-fill"></i></span>
            <input type="text"
                   name="usuario"
                   class="field-input"
                   placeholder="Usuario"
                   value="<?= htmlspecialchars($usuarioRecordado) ?>"
                   required>
        </div>

        <div class="field-wrap">
            <span class="field-icon"><i class="bi bi-lock-fill"></i></span>
            <input type="password"
                   name="password"
                   class="field-input"
                   placeholder="Contraseña"
                   required>
        </div>

        <div class="meta-row">
            <label class="d-inline-flex align-items-center mb-0 cursor-pointer">
                <input type="checkbox"
                       class="form-check-input"
                       name="recordarme"
                       <?= $usuarioRecordado !== '' ? 'checked' : '' ?>>
                <span>Recordarme</span>
            </label>
            <a href="#" class="forgot-link" data-bs-toggle="modal" data-bs-target="#modalRecuperar">
                ¿Olvidaste tu contraseña?
            </a>
        </div>

        <button type="submit" class="btn-login-submit">Iniciar sesión</button>
    </form>
</div>

<!-- Modal ¿Olvidaste tu contraseña? -->
<div class="modal fade" id="modalRecuperar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold mb-0">Recuperar contraseña</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="POST" action="login.php">
                <input type="hidden" name="accion" value="recuperar">
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small">Usuario</label>
                        <input type="text" name="usuario_recuperar" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small">Nueva contraseña</label>
                        <input type="password" name="nueva_password" class="form-control form-control-sm" minlength="4" required>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="module" src="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>