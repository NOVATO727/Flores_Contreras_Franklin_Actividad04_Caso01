<a class="volver" href="./">← Lotes</a>
<header class="encabezado"><h1>Crear lote</h1></header>
<section class="panel interior formulario-lote">
    <form method="post" class="formulario">
        <input type="hidden" name="token" value="<?= escapar($_SESSION['token']) ?>">
        <label>Sede<select name="sede"><?php foreach ($sedes as $s): ?>
            <option value="<?= escapar($s['sede_id']) ?>"><?= escapar($s['sede']) ?></option>
        <?php endforeach ?></select></label>
        <label>Código<input name="codigo" maxlength="16" placeholder="L-020" required></label>
        <label>Mobiliario<input name="titulo" maxlength="100" required></label>
        <label>Precio base en soles<input name="base" inputmode="decimal" placeholder="80.00" required></label>
        <label>Fecha y hora de cierre en Lima<input name="cierre" type="datetime-local" required></label>
        <button class="boton" name="accion" value="crear">Guardar lote</button>
    </form>
</section>
