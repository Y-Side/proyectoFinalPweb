<?php
/**
 * Cabecera común del dashboard: <head>, barra superior, menú lateral y apertura de <main>.
 *
 * La página que lo incluye define antes, en su propio código (nunca a partir de datos del usuario):
 *   $pageTitle   Título de la página; se muestra como "<título> | BookManager".
 *   $activePage  Opción activa del menú: 'inicio', 'tiendas' o 'titulos'.
 *   $basePath    Prefijo relativo hasta la raíz del proyecto para las URLs del navegador:
 *                './' en la raíz y '../../' en views/<módulo>/.
 *
 * La página debe gestionar antes la sesión, las consultas, las redirecciones y los códigos HTTP:
 * a partir de aquí se envía HTML. Se cierra con includes/footer.php.
 */

declare(strict_types=1);

$pageTitle = isset($pageTitle) && is_string($pageTitle) && $pageTitle !== '' ? $pageTitle : 'BookManager';
$activePage = isset($activePage) && is_string($activePage) ? $activePage : '';
$basePath = isset($basePath) && is_string($basePath) ? $basePath : './';

// Solo se admiten prefijos relativos ('./', '../', '../../', ...): nunca rutas absolutas ni dominios.
if (preg_match('#^(\./|(\.\./)+)$#', $basePath) !== 1) {
    throw new LogicException('$basePath debe ser un prefijo relativo como ./ o ../../');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> | BookManager</title>
    <link rel="icon" href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>assets/css/dashboard.css">
</head>
<body class="bg-light">

<header class="navbar dashboard-navbar sticky-top bg-dark flex-md-nowrap p-0 shadow" data-bs-theme="dark">
    <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3 fs-6 text-white d-flex align-items-center gap-2"
       href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>index.php">
        <img src="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>assets/img/favicon.svg" alt="" width="24" height="24">
        BookManager
    </a>
    <button class="navbar-toggler d-md-none border-0 me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"
            aria-controls="sidebarMenu" aria-label="Mostrar el menú">
        <span class="navbar-toggler-icon"></span>
    </button>
</header>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/sidebar.php'; ?>

        <main class="dashboard-main col-md-9 ms-sm-auto col-lg-10 px-3 px-md-4 d-flex flex-column">
