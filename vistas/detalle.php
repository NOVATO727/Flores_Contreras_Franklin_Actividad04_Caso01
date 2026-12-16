<a class="volver" href="./">← Lotes</a>
<header class="encabezado">
    <div><p><?= escapar($lote['codigo']) ?> · Sede <?= escapar($lote['sede']) ?></p>
        <h1><?= escapar($lote['titulo']) ?></h1></div>
    <span class="estado <?= escapar(strtolower($lote['estado'])) ?>"><?= escapar($lote['estado']) ?></span>
</header>
<?php if ($relojFijo): ?><p class="reloj">Reloj de prueba <time><?= escapar(fechaVisible($ahora)) ?></time> · Lima</p><?php endif ?>
<div class="detalle">
    <div>
        <dl class="panel ficha">
            <div><dt>Precio base</dt><dd><?= escapar(soles($lote['base_centimos'])) ?></dd></div>
            <div><dt>Cierre en Lima</dt><dd><?= escapar(fechaVisible($lote['cierra_en'])) ?></dd></div>
        </dl>
        <?php if ($lote['estado'] !== 'Abierto'): ?>
            <section class="panel interior">
                <h2><?= $lote['estado'] === 'Anulado' ? 'Adjudicación anterior' : 'Resultado del cierre' ?></h2>
                <?php if ($resultado): ?>
                    <p>Oferta #<?= escapar($resultado['oferta_ganadora_id']) ?> · <?= escapar($resultado['postor']) ?> · <strong><?= escapar(soles($resultado['importe_centimos'])) ?></strong></p>
                <?php else: ?><p>El lote quedó desierto.</p><?php endif ?>
            </section>
        <?php endif ?>
        <section class="panel interior">
            <h2><?= $veTodas ? 'Ofertas del lote' : 'Mis ofertas' ?></h2>
            <?php if ($ofertas === []): ?><p>Aún no hay ofertas para mostrar.</p><?php else: ?>
            <div class="tabla">
                <table><thead><tr><th scope="col">Oferta</th><?php if ($veTodas): ?><th scope="col">Postor</th><?php endif ?><th scope="col">Importe</th><th scope="col">Recibida en Lima</th></tr></thead>
                    <tbody><?php foreach ($ofertas as $oferta): ?><tr>
                        <th scope="row">#<?= escapar($oferta['id']) ?></th>
                        <?php if ($veTodas): ?><td><?= escapar($oferta['postor']) ?></td><?php endif ?>
                        <td class="importe"><?= escapar(soles($oferta['importe_centimos'])) ?></td>
                        <td><?= escapar(fechaVisible($oferta['recibida_en'])) ?></td>
                    </tr><?php endforeach ?></tbody>
                </table>
            </div>
            <?php endif ?>
        </section>
    </div>
    <div>
        <?php if ($lote['estado'] === 'Abierto' && ($puedeOfertar || $gestiona)): ?>
        <section class="panel interior">
            <?php if ($puedeOfertar): ?>
                <h2>Registrar oferta</h2>
                <?php if ($ahora < $lote['cierra_en']): ?>
                    <form method="post" class="formulario">
                        <input type="hidden" name="token" value="<?= escapar($_SESSION['token']) ?>">
                        <input type="hidden" name="id" value="<?= escapar($lote['id']) ?>">
                        <label>Importe en soles<input name="importe" inputmode="decimal" placeholder="120.00" required></label>
                        <button class="boton" name="accion" value="ofertar">Registrar oferta</button>
                    </form>
                <?php else: ?><p>El plazo de ofertas terminó.</p><?php endif ?>
            <?php endif ?>
            <?php if ($gestiona): ?>
                <h2>Cerrar lote</h2>
                <?php if ($ahora >= $lote['cierra_en']): ?>
                    <form method="post" class="formulario">
                        <input type="hidden" name="token" value="<?= escapar($_SESSION['token']) ?>">
                        <input type="hidden" name="id" value="<?= escapar($lote['id']) ?>">
                        <button class="boton" name="accion" value="cerrar">Cerrar lote</button>
                    </form>
                <?php else: ?><p>El cierre estará disponible a la hora indicada.</p><?php endif ?>
            <?php endif ?>
        </section>
        <?php endif ?>
        <?php if ($gestiona && $lote['estado'] === 'Adjudicado'): ?>
        <section class="panel interior">
            <h2>Anular adjudicación</h2>
            <form method="post" class="formulario">
                <input type="hidden" name="token" value="<?= escapar($_SESSION['token']) ?>">
                <input type="hidden" name="id" value="<?= escapar($lote['id']) ?>">
                <label>Motivo<textarea name="motivo" rows="3" maxlength="200" required></textarea></label>
                <button class="boton peligro" name="accion" value="anular">Anular adjudicación</button>
            </form>
        </section>
        <?php endif ?>
        <section class="panel interior">
            <h2>Historial de estados</h2>
            <?php if ($historial === []): ?><p>Aún no hay movimientos.</p><?php else: ?>
                <?php $accionesHistorial = ['crear' => 'Lote creado', 'cerrar' => 'Lote cerrado', 'anular' => 'Adjudicación anulada']; ?>
                <ol class="historial"><?php foreach ($historial as $evento): ?>
                    <li><strong><?= escapar($accionesHistorial[$evento['accion']]) ?></strong>
                        <span class="estado <?= escapar(strtolower($evento['estado_nuevo'])) ?>"><?= escapar($evento['estado_nuevo']) ?></span>
                        <small><?= escapar($evento['actor']) ?> · <?= escapar(fechaVisible($evento['registrado_en'])) ?></small>
                        <?php if ($evento['motivo'] !== null && $veTodas): ?><p><?= escapar($evento['motivo']) ?></p><?php endif ?>
                    </li>
                <?php endforeach ?></ol>
            <?php endif ?>
        </section>
    </div>
</div>
