<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subasta interna de mobiliario</title>
    <link rel="stylesheet" href="estilos.css">
    <?php if ($vista === 'acceso'): ?><script src="acceso.js" defer></script><?php endif ?>
</head>
<body>
<header class="barra">
    <div class="contenedor navegador">
        <a class="marca" href="./">Subasta interna <span>Mobiliario</span></a>
        <?php if (isset($cuenta)): ?>
            <nav aria-label="Navegación principal">
                <a href="./" <?= $vista === 'lotes' ? 'aria-current="page"' : '' ?>>Lotes</a>
                <?php if (in_array('auditoria', array_column($cuenta['alcances'], 'rol'), true)): ?>
                    <a href="?vista=resumen" <?= $vista === 'resumen' ? 'aria-current="page"' : '' ?>>Resumen</a>
                <?php endif ?>
            </nav>
            <div class="cuenta">
                <span><?= escapar($cuenta['nombre']) ?></span>
                <form method="post"><input type="hidden" name="token" value="<?= escapar($_SESSION['token']) ?>">
                    <button class="boton secundario" name="accion" value="salir">Salir</button>
                </form>
            </div>
        <?php endif ?>
    </div>
</header>
<main class="contenedor <?= $vista === 'acceso' ? 'entrada' : '' ?>">
    <?php if ($aviso): ?><p class="aviso" role="status"><?= escapar($aviso) ?></p><?php endif ?>
    <?php require __DIR__ . '/' . $vista . '.php' ?>
</main>
</body>
</html>
