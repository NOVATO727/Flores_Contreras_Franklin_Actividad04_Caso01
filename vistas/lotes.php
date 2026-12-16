<header class="encabezado">
    <div>
        <h1>Lotes de mobiliario</h1>
        <?php $nombresSedes = array_unique(array_column($cuenta['alcances'], 'sede')); ?>
        <?php if ($nombresSedes !== []): ?>
            <p><?= count($nombresSedes) === 1 ? 'Sede' : 'Sedes' ?> <?= escapar(implode(' · ', $nombresSedes)) ?></p>
        <?php endif ?>
    </div>
    <?php if (in_array('subastador', array_column($cuenta['alcances'], 'rol'), true)): ?>
        <a class="boton" href="?vista=nuevo">Crear lote</a>
    <?php endif ?>
</header>
<?php if ($relojFijo): ?><p class="reloj">Reloj de prueba <time><?= escapar(fechaVisible($ahora)) ?></time> · Lima</p><?php endif ?>
<div class="panel tabla">
    <table>
        <thead><tr><th scope="col">Lote</th><th scope="col">Sede</th><th scope="col">Base</th><th scope="col">Cierre en Lima</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead>
        <tbody>
        <?php foreach ($lotes as $lote): ?>
            <tr>
                <th scope="row"><strong><?= escapar($lote['titulo']) ?></strong><small><?= escapar($lote['codigo']) ?></small></th>
                <td><?= escapar($lote['sede']) ?></td>
                <td class="importe"><?= escapar(soles($lote['base_centimos'])) ?></td>
                <td><time><?= escapar(fechaVisible($lote['cierra_en'])) ?></time></td>
                <td>
                    <span class="estado <?= escapar(strtolower($lote['estado'])) ?>"><?= escapar($lote['estado']) ?></span>
                    <?php if ($lote['estado'] === 'Abierto' && $ahora >= $lote['cierra_en']): ?>
                        <small class="plazo-vencido">Plazo vencido</small>
                    <?php endif ?>
                </td>
                <td><a href="?vista=detalle&amp;id=<?= escapar($lote['id']) ?>" aria-label="Ver lote <?= escapar($lote['codigo']) ?>">Ver lote</a></td>
            </tr>
        <?php endforeach ?>
        <?php if ($lotes === []): ?><tr><td colspan="6">Todavía no hay lotes en tus sedes.</td></tr><?php endif ?>
        </tbody>
    </table>
</div>
