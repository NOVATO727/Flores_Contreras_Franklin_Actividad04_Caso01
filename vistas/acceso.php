<section class="introduccion">
    <h1>Subasta interna<br>de mobiliario</h1>
    <p>Consulta los lotes de tu sede, registra ofertas y revisa el resultado al cierre.</p>
    <dl class="procesos">
        <div><dt>Postor</dt><dd>Consulta tus lotes y ofertas.</dd></div>
        <div><dt>Subastador</dt><dd>Administra los lotes de tu sede.</dd></div>
        <div><dt>Auditoría</dt><dd>Consulta y exporta el resumen.</dd></div>
    </dl>
</section>
<section class="panel panel-acceso">
    <h2>Iniciar sesión</h2>
    <?php if (isset($mensaje)): ?><p class="error" role="alert"><?= escapar($mensaje) ?></p><?php endif ?>
    <form method="post" class="formulario">
        <input type="hidden" name="token" value="<?= escapar($_SESSION['token']) ?>">
        <label>Usuario<input name="usuario" maxlength="40" autocomplete="username" required></label>
        <label>Contraseña<input name="clave" type="password" autocomplete="current-password" required></label>
        <button class="boton" name="accion" value="entrar">Entrar</button>
    </form>
    <details class="cuentas-demo">
        <summary>Cuentas de demostración</summary>
        <p>Clave común <code>Subasta01-demo!</code></p>
        <ul>
            <li>Postor Norte <code>postor_norte</code></li><li>Segundo postor Norte <code>postor_norte2</code></li>
            <li>Subastador Norte <code>subastador_norte</code></li><li>Subastador Sur <code>subastador_sur</code></li>
            <li>Auditoría Norte <code>auditoria_norte</code></li><li>Auditoría Sur <code>auditoria_sur</code></li>
            <li>Postor Sur <code>postor_sur</code></li><li>Segundo postor Sur <code>postor_sur2</code></li>
        </ul>
    </details>
</section>
