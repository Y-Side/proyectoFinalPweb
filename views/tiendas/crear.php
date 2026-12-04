<?php

declare(strict_types=1);

// La sesión se inicia antes de cualquier salida HTML (CSRF y mensaje de éxito).
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Tienda.php';
require_once __DIR__ . '/../../controllers/TiendaController.php';
require_once __DIR__ . '/../../includes/csrf.php';

/**
 * Escapa un valor para mostrarlo en HTML (contenido o atributos).
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Campos del formulario: nombre de la columna => longitud máxima.
$fields = [
    'id_tienda' => 4,
    'nombre_tienda' => 40,
    'direcc_tienda' => 40,
    'ciudad' => 15,
    'estado' => 2,
    'pais' => 3,
    'cod_postal' => 5,
    'terminos' => 6,
];

// Valores que se vuelven a mostrar en los inputs (siempre texto).
$old = array_fill_keys(array_keys($fields), '');
$errors = [];
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [];
    foreach (array_keys($fields) as $field) {
        // Se pasan tal cual al controlador, que valida el tipo y la longitud.
        $data[$field] = $_POST[$field] ?? '';
        // Solo se conservan en el formulario los valores que llegaron como texto.
        $old[$field] = is_string($data[$field]) ? $data[$field] : '';
    }

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !validateCsrfToken($token)) {
        http_response_code(400);
        $message = 'La sesión del formulario no es válida o ha caducado. Vuelva a enviarlo.';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            $tiendaModel = new Tienda($db);
            $controller = new TiendaController($tiendaModel);

            $result = $controller->create($data);

            if ($result['success'] === true) {
                $_SESSION['success_message'] = $result['message'];
                header('Location: index.php', true, 303);
                exit;
            }

            $message = $result['message'];
            $errors = $result['errors'];
        } catch (Throwable $exception) {
            // El detalle técnico va al log del servidor; al usuario solo se le muestra un mensaje general.
            error_log('views/tiendas/crear.php: ' . $exception->getMessage());
            $message = 'No se pudo conectar con la base de datos. Inténtelo más tarde.';
        }
    }
}

$csrfToken = generateCsrfToken();

// Etiquetas de los campos. Los obligatorios llevan asterisco.
$labels = [
    'id_tienda' => 'Identificador',
    'nombre_tienda' => 'Nombre',
    'direcc_tienda' => 'Dirección',
    'ciudad' => 'Ciudad',
    'estado' => 'Estado',
    'pais' => 'País',
    'cod_postal' => 'Código postal',
    'terminos' => 'Términos',
];
$required = ['id_tienda', 'nombre_tienda'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrar tienda | BookManager</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body class="bg-light">
<div class="container-fluid py-4">
    <div class="card shadow-sm">
        <div class="card-header">
            <h1 class="h4 mb-0">Registrar tienda</h1>
        </div>
        <div class="card-body">
            <?php if ($message !== null): ?>
                <div class="alert alert-danger" role="alert"><?= e($message) ?></div>
            <?php endif; ?>

            <p class="text-muted small">Los campos marcados con <span class="text-danger">*</span> son obligatorios.</p>

            <form method="post" action="crear.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="row g-3">
                    <?php foreach ($fields as $field => $maxLength): ?>
                        <?php
                        $hasError = isset($errors[$field]) && is_string($errors[$field]);
                        $isRequired = in_array($field, $required, true);
                        ?>
                        <div class="col-md-6">
                            <label for="<?= e($field) ?>" class="form-label">
                                <?= e($labels[$field]) ?>
                                <?php if ($isRequired): ?><span class="text-danger">*</span><?php endif; ?>
                            </label>
                            <input type="text"
                                   id="<?= e($field) ?>"
                                   name="<?= e($field) ?>"
                                   class="form-control<?= $hasError ? ' is-invalid' : '' ?>"
                                   value="<?= e($old[$field]) ?>"
                                   maxlength="<?= $maxLength ?>"
                                   <?= $isRequired ? 'required' : '' ?>
                                   <?= $hasError ? 'aria-describedby="' . e($field) . '-error"' : '' ?>>
                            <?php if ($hasError): ?>
                                <div id="<?= e($field) ?>-error" class="invalid-feedback"><?= e($errors[$field]) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Guardar tienda</button>
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
