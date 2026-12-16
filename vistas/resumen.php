<header class="encabezado">
    <div><h1>Resumen de subastas</h1><p>Auditoría por sede y estado</p></div>
    <a class="boton" href="?<?= escapar(http_build_query(['vista'=>'csv','sede'=>$sede,'estado'=>$estado])) ?>">Exportar CSV</a>
</header>
<form method="get" class="panel interior filtros">
    <input type="hidden" name="vista" value="resumen">
    <label>Sede<select name="sede">
        <option value="">Mis sedes</option>
        <?php foreach ($sedes as $s): ?><option value="<?= escapar($s['sede_id']) ?>" <?= $sede === (int) $s['sede_id'] ? 'selected' : '' ?>><?= escapar($s['sede']) ?></option><?php endforeach ?>
    </select></label>
    <label>Estado<select name="estado">
        <option value="">Todos</option>
        <?php foreach (ServicioCaso::ESTADOS as $opcion): ?><option <?= $estado === $opcion ? 'selected' : '' ?>><?= escapar($opcion) ?></option><?php endforeach ?>
    </select></label>
    <button class="boton secundario">Aplicar filtros</button>
</form>
<?php (new ReporteVista())->render($filas) ?>
