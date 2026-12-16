<div class="panel tabla">
<table>
    <thead><tr><?php foreach ($columnas as $columna): ?><th scope="col"><?= escapar($columna) ?></th><?php endforeach ?></tr></thead>
    <tbody><?php foreach ($filas as $fila): ?><tr>
        <th scope="row"><?= escapar($fila['sede']) ?></th>
        <td><?= escapar($fila['estado']) ?></td><td><?= escapar($fila['lotes']) ?></td>
        <td class="importe"><?= escapar(soles($fila['vigente_centimos'])) ?></td>
    </tr><?php endforeach ?>
    <?php if ($filas === []): ?><tr><td colspan="4">No hay sedes para los filtros seleccionados.</td></tr><?php endif ?>
    </tbody>
</table>
</div>
