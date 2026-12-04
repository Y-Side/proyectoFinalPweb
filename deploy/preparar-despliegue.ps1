<#
.SYNOPSIS
    Prepara una carpeta con los archivos de BookManager que se suben a Alwaysdata.

.DESCRIPTION
    Copia únicamente los archivos de una lista permitida a una carpeta nueva fuera del repositorio
    y comprueba que no contenga archivos privados ni las credenciales locales.
    No modifica el repositorio, no se conecta al servidor, no ejecuta scp y no contiene contraseñas.
    La base de datos (database/dblibreria.sql) se importa por separado (ver docs/despliegue-alwaysdata.md).

.PARAMETER Destino
    Carpeta que se creará con el paquete. Por defecto, una carpeta con fecha en el directorio temporal.
    Debe estar fuera del repositorio y no existir.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File .\deploy\preparar-despliegue.ps1
#>
param(
    [string]$Destino = (Join-Path ([System.IO.Path]::GetTempPath()) ('bookmanager-despliegue-' + (Get-Date -Format 'yyyyMMdd-HHmmss')))
)

$ErrorActionPreference = 'Stop'
$raiz = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path

# Lista permitida: solo lo necesario para ejecutar la aplicación (rutas relativas a la raíz).
$permitidos = @(
    'index.php',
    '.htaccess',
    '.user.ini',
    'config/.htaccess',
    'config/Database.php',
    'models/.htaccess',
    'models/Tienda.php',
    'models/Titulo.php',
    'models/Publicador.php',
    'controllers/.htaccess',
    'controllers/TiendaController.php',
    'controllers/TituloController.php',
    'includes/.htaccess',
    'includes/csrf.php',
    'includes/header.php',
    'includes/sidebar.php',
    'includes/footer.php',
    'views/.htaccess',
    'views/tiendas/index.php',
    'views/tiendas/crear.php',
    'views/tiendas/editar.php',
    'views/tiendas/eliminar.php',
    'views/titulos/index.php',
    'views/titulos/crear.php',
    'views/titulos/editar.php',
    'views/titulos/eliminar.php',
    'assets/css/dashboard.css',
    'assets/img/favicon.svg'
)

# 1. El destino debe ser nuevo y estar fuera del repositorio.
$destinoCompleto = [System.IO.Path]::GetFullPath($Destino)
if ($destinoCompleto.StartsWith($raiz, [System.StringComparison]::OrdinalIgnoreCase)) {
    throw "El destino no puede estar dentro del repositorio: $destinoCompleto"
}
if (Test-Path -LiteralPath $destinoCompleto) {
    throw "El destino ya existe; indique una carpeta nueva: $destinoCompleto"
}

# 2. Copiar solo los archivos permitidos.
foreach ($relativo in $permitidos) {
    $origen = Join-Path $raiz $relativo
    if (-not (Test-Path -LiteralPath $origen -PathType Leaf)) {
        throw "Falta un archivo de la lista permitida: $relativo"
    }
    $copia = Join-Path $destinoCompleto $relativo
    New-Item -ItemType Directory -Force -Path (Split-Path -Parent $copia) | Out-Null
    Copy-Item -LiteralPath $origen -Destination $copia
}

# 3. Comprobaciones del paquete.
$archivos = @(Get-ChildItem -LiteralPath $destinoCompleto -Recurse -File -Force)
if ($archivos.Count -ne $permitidos.Count) {
    throw "El paquete tiene $($archivos.Count) archivos y la lista permitida $($permitidos.Count)."
}

$prohibidos = $archivos | Where-Object {
    $_.Name -in @('.env', '.env.example', 'database.local.php', 'database.example.php', 'compose.yaml') -or
    $_.Extension -in @('.sql', '.md', '.log', '.bak', '.zip', '.ps1') -or
    $_.FullName -match '[\\/](\.git|docs|database|deploy)[\\/]'
}
if ($prohibidos) {
    throw "El paquete contiene archivos prohibidos: $($prohibidos.FullName -join ', ')"
}

# Las credenciales locales (.env y config/database.local.php) no deben aparecer en ningún archivo.
# Se comparan sin mostrarlas.
$secretos = @()
$envLocal = Join-Path $raiz '.env'
if (Test-Path -LiteralPath $envLocal) {
    foreach ($linea in Get-Content -LiteralPath $envLocal) {
        if ($linea -match '^\s*[A-Z_]*PASSWORD[A-Z_]*\s*=\s*(.+?)\s*$') { $secretos += $Matches[1] }
    }
}
$configLocal = Join-Path $raiz 'config/database.local.php'
if (Test-Path -LiteralPath $configLocal) {
    $texto = Get-Content -LiteralPath $configLocal -Raw
    if ($texto -match "'password'\s*=>\s*'([^']+)'") { $secretos += $Matches[1] }
}
foreach ($secreto in ($secretos | Where-Object { $_.Length -ge 8 })) {
    $coincidencias = $archivos | Select-String -SimpleMatch -Pattern $secreto -List
    if ($coincidencias) {
        throw "Un archivo del paquete contiene una credencial local: $($coincidencias.Path -join ', ')"
    }
}

# 4. Manifiesto SHA-256 (fuera del paquete) para comprobar la copia en el servidor.
# Formato de sha256sum con finales LF, para comprobarlo en el servidor con: sha256sum -c <manifiesto>
# Se usa .NET directamente: Get-FileHash depende de un módulo que puede no cargarse según el PSModulePath.
$manifiesto = $destinoCompleto + '.sha256.txt'
$sha256 = [System.Security.Cryptography.SHA256]::Create()
$lineas = $archivos | Sort-Object FullName | ForEach-Object {
    $relativo = $_.FullName.Substring($destinoCompleto.Length + 1).Replace('\', '/')
    $hash = -join ($sha256.ComputeHash([System.IO.File]::ReadAllBytes($_.FullName)) | ForEach-Object { $_.ToString('x2') })
    '{0}  {1}' -f $hash, $relativo
}
$sha256.Dispose()
[System.IO.File]::WriteAllText($manifiesto, (($lineas -join "`n") + "`n"), [System.Text.Encoding]::ASCII)

$commit = ''
$pendientes = ''
if (Get-Command git -ErrorAction SilentlyContinue) {
    $commit = (& git -C $raiz rev-parse --short HEAD 2>$null)
    $pendientes = (& git -C $raiz status --porcelain 2>$null)
}

Write-Output "Paquete preparado: $destinoCompleto"
Write-Output "Archivos: $($archivos.Count) (lista permitida completa, sin archivos privados ni credenciales locales: $($secretos.Count) comprobadas)"
Write-Output "Manifiesto SHA-256: $manifiesto"
if ($commit) { Write-Output "Commit de origen: $commit" }
if ($pendientes) { Write-Output 'AVISO: el repositorio tiene cambios sin commit; el paquete incluye el estado actual de los archivos.' }
Write-Output 'No se ha transferido nada. Siga docs/despliegue-alwaysdata.md para subir el paquete.'
