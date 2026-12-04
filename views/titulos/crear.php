<?php

declare(strict_types=1);

// La sesión se inicia antes de cualquier salida HTML (CSRF y mensaje de éxito).
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Titulo.php';
require_once __DIR__ . '/../../models/Publicador.php';
require_once __DIR__ . '/../../controllers/TituloController.php';
require_once __DIR__ . '/../../includes/csrf.php';

/**
 * Escapa un valor para mostrarlo en HTML (contenido o atributos).
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Devuelve la fecha si se puede mostrar en un input datetime-local ('Y-m-d\TH:i' o 'Y-m-d\TH:i:s').
 * Si no es una fecha real con ese formato, devuelve '' (no se corrige ni se inventa).
 */
function datetimeLocalValue(string $value): string
{
    foreach (['Y-m-d\TH:i:s', 'Y-m-d\TH:i'] as $format) {
        $date = DateTime::createFromFormat('!' . $format, $value);
        if ($date !== false && $date->format($format) === $value) {
            return $value;
        }
    }

    return '';
}

// Campos del formulario (se envían todos como texto; el controlador valida y convierte).
$fields = ['id_titulo', 'titulo', 'tipo', 'id_pub', 'precio', 'avance', 'total_ventas', 'fecha_pub', 'contrato', 'notas'];

// Valores que se vuelven a mostrar en el formulario (siempre texto).
$old = array_fill_keys($fields, '');
$errors = [];
$message = null;
$loadError = null;
$publicadores = [];

try {
    $database = new Database();
    $db = $database->getConnection();

    // Ambos modelos comparten la misma conexión PDO.
    $tituloModel = new Titulo($db);
    $publicadorModel = new Publicador($db);
    $controller = new TituloController($tituloModel, $publicadorModel);

    // Opciones del selector, cargadas desde MySQL.
    $publicadores = $controller->getPublicadores();
} catch (Throwable $exception) {
    // El detalle técnico va al log del servidor; al usuario solo se le muestra un mensaje general.
    error_log('views/titulos/crear.php: ' . $exception->getMessage());
    http_response_code(500);
    $loadError = 'No se pudo cargar el formulario. Compruebe la conexión con la base de datos e inténtelo más tarde.';
}

if ($loadError === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [];
    foreach ($fields as $field) {
        // Se pasan tal cual al controlador, que valida el tipo, el formato y la longitud.
        $data[$field] = $_POST[$field] ?? '';
        // Solo se conservan en el formulario los valores que llegaron como texto.
        $old[$field] = is_string($data[$field]) ? $data[$field] : '';
    }
    // Una fecha que no se puede representar en datetime-local se deja vacía (su error se muestra igualmente).
    $old['fecha_pub'] = datetimeLocalValue($old['fecha_pub']);

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !validateCsrfToken($token)) {
        http_response_code(400);
        $message = 'La sesión del formulario no es válida o ha caducado. Vuelva a enviarlo.';
    } elseif ($publicadores === []) {
        $message = 'No se puede registrar el título porque no hay publicadores registrados.';
    } else {
        try {
            $result = $controller->create($data);

            if ($result['success'] === true) {
                $_SESSION['titulo_success_message'] = $result['message'];
                header('Location: index.php', true, 303);
                exit;
            }

            $message = $result['message'];
            $errors = $result['errors'];
        } catch (Throwable $exception) {
            error_log('views/titulos/crear.php: ' . $exception->getMessage());
            http_response_code(500);
            $message = 'No se pudo registrar el título. Inténtelo más tarde.';
        }
    }
}

$csrfToken = generateCsrfToken();

// Clase is-invalid y mensaje de error de un campo.
$invalid = fn(string $field): string => isset($errors[$field]) && is_string($errors[$field]) ? ' is-invalid' : '';
$feedback = function (string $field) use ($errors): string {
    if (!isset($errors[$field]) || !is_string($errors[$field])) {
        return '';
    }
    return '<div id="' . e($field) . '-error" class="invalid-feedback">' . e($errors[$field]) . '</div>';
};
$describedBy = fn(string $field): string => isset($errors[$field]) ? ' aria-describedby="' . e($field) . '-error"' : '';
$required = '<span class="text-danger">*</span>';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrar título | BookManager</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body class="bg-light">
<div class="container-fluid py-4">
    <div class="card shadow-sm">
        <div class="card-header">
            <h1 class="h4 mb-0">Registrar título</h1>
        </div>
        <div class="card-body">
            <?php if ($loadError !== null): ?>
                <div class="alert alert-danger" role="alert"><?= e($loadError) ?></div>
                <a href="index.php" class="btn btn-secondary">Volver al listado</a>
            <?php else: ?>
                <?php if ($message !== null): ?>
                    <div class="alert alert-danger" role="alert"><?= e($message) ?></div>
                <?php endif; ?>

                <?php if ($publicadores === []): ?>
                    <div class="alert alert-warning" role="alert">
                        No hay publicadores registrados. Debe existir al menos uno para poder registrar un título.
                    </div>
                <?php endif; ?>

                <p class="text-muted small">Los campos marcados con <?= $required ?> son obligatorios.</p>

                <form method="post" action="crear.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="id_titulo" class="form-label">Identificador <?= $required ?></label>
                            <input type="text" id="id_titulo" name="id_titulo" class="form-control<?= $invalid('id_titulo') ?>"
                                   value="<?= e($old['id_titulo']) ?>" maxlength="6" required<?= $describedBy('id_titulo') ?>>
                            <?= $feedback('id_titulo') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="titulo" class="form-label">Título <?= $required ?></label>
                            <input type="text" id="titulo" name="titulo" class="form-control<?= $invalid('titulo') ?>"
                                   value="<?= e($old['titulo']) ?>" maxlength="60" required<?= $describedBy('titulo') ?>>
                            <?= $feedback('titulo') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="tipo" class="form-label">Tipo</label>
                            <input type="text" id="tipo" name="tipo" class="form-control<?= $invalid('tipo') ?>"
                                   value="<?= e($old['tipo']) ?>" maxlength="15"<?= $describedBy('tipo') ?>>
                            <?= $feedback('tipo') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="id_pub" class="form-label">Publicador <?= $required ?></label>
                            <select id="id_pub" name="id_pub" class="form-select<?= $invalid('id_pub') ?>" required<?= $describedBy('id_pub') ?>>
                                <option value="">Seleccione un publicador</option>
                                <?php foreach ($publicadores as $publicador): ?>
                                    <?php $idPub = (string) $publicador['id_pub']; ?>
                                    <option value="<?= e($idPub) ?>"<?= $old['id_pub'] === $idPub ? ' selected' : '' ?>>
                                        <?= e((string) $publicador['nombre_pub']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= $feedback('id_pub') ?>
                        </div>

                        <div class="col-md-4">
                            <label for="precio" class="form-label">Precio</label>
                            <input type="text" id="precio" name="precio" class="form-control<?= $invalid('precio') ?>"
                                   value="<?= e($old['precio']) ?>" inputmode="decimal" aria-describedby="decimal-help<?= isset($errors['precio']) ? ' precio-error' : '' ?>">
                            <?= $feedback('precio') ?>
                        </div>

                        <div class="col-md-4">
                            <label for="avance" class="form-label">Avance</label>
                            <input type="text" id="avance" name="avance" class="form-control<?= $invalid('avance') ?>"
                                   value="<?= e($old['avance']) ?>" inputmode="decimal" aria-describedby="decimal-help<?= isset($errors['avance']) ? ' avance-error' : '' ?>">
                            <?= $feedback('avance') ?>
                        </div>

                        <div class="col-md-4">
                            <label for="total_ventas" class="form-label">Total de ventas</label>
                            <input type="text" id="total_ventas" name="total_ventas" class="form-control<?= $invalid('total_ventas') ?>"
                                   value="<?= e($old['total_ventas']) ?>" inputmode="numeric"<?= $describedBy('total_ventas') ?>>
                            <?= $feedback('total_ventas') ?>
                        </div>

                        <div class="col-12 mt-1">
                            <div id="decimal-help" class="form-text">
                                Precio y avance: use punto como separador decimal (por ejemplo, 19.99). Los campos numéricos vacíos quedan sin valor.
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="fecha_pub" class="form-label">Fecha de publicación <?= $required ?></label>
                            <input type="datetime-local" id="fecha_pub" name="fecha_pub" class="form-control<?= $invalid('fecha_pub') ?>"
                                   value="<?= e($old['fecha_pub']) ?>" step="1" required<?= $describedBy('fecha_pub') ?>>
                            <?= $feedback('fecha_pub') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="contrato" class="form-label">Contrato <?= $required ?></label>
                            <select id="contrato" name="contrato" class="form-select<?= $invalid('contrato') ?>" required<?= $describedBy('contrato') ?>>
                                <option value="">Seleccione una opción</option>
                                <option value="0"<?= $old['contrato'] === '0' ? ' selected' : '' ?>>No</option>
                                <option value="1"<?= $old['contrato'] === '1' ? ' selected' : '' ?>>Sí</option>
                            </select>
                            <?= $feedback('contrato') ?>
                        </div>

                        <div class="col-12">
                            <label for="notas" class="form-label">Notas</label>
                            <textarea id="notas" name="notas" class="form-control<?= $invalid('notas') ?>" rows="3"
                                      maxlength="255"<?= $describedBy('notas') ?>><?= e($old['notas']) ?></textarea>
                            <?= $feedback('notas') ?>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"<?= $publicadores === [] ? ' disabled' : '' ?>>Guardar título</button>
                        <a href="index.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
