<section class="introduccion">
    <h1>Subasta interna<br>de mobiliario</h1>
    <p>Revisa qué muebles se subastan en tu sede y cuándo vence el plazo para ofertar.</p>
    <dl class="procesos">
        <div><dt>Postor</dt><dd>Envía una oferta y consulta el resultado.</dd></div>
        <div><dt>Subastador</dt><dd>Crea lotes y registra el cierre cuando vence el plazo.</dd></div>
        <div><dt>Auditoría</dt><dd>Revisa las adjudicaciones por sede y descarga el resumen.</dd></div>
    </dl>
</section>
<section class="panel panel-acceso">
    <h2>Iniciar sesión</h2>
    <?php if (isset($mensaje)): ?><p class="error" role="alert"><?= escapar($mensaje) ?></p><?php endif ?>
    <form method="post" class="formulario" id="formulario-acceso">
        <input type="hidden" name="token" value="<?= escapar($_SESSION['token']) ?>">
        <label>Usuario<input name="usuario" maxlength="40" autocomplete="username" required></label>
        <label>Contraseña<input name="clave" type="password" autocomplete="current-password" required></label>
        <button class="boton" name="accion" value="entrar">Entrar</button>
    </form>
    <details class="cuentas-demo">
        <summary>Usar una cuenta de demostración</summary>
        <p>Clave común <code id="clave-demo">Subasta01-demo!</code></p>
        <ul class="lista-cuentas">
            <?php foreach ([
                'postor_norte' => 'Postor Norte',
                'subastador_norte' => 'Subastador Norte',
                'auditoria_norte' => 'Auditoría Norte',
                'postor_norte2' => 'Segundo postor Norte',
                'postor_sur' => 'Postor Sur',
                'subastador_sur' => 'Subastador Sur',
                'auditoria_sur' => 'Auditoría Sur',
                'postor_sur2' => 'Segundo postor Sur',
            ] as $usuarioDemo => $nombreDemo): ?>
                <li>
                    <button type="button" class="boton secundario" data-usuario-demo="<?= escapar($usuarioDemo) ?>">
                        <?= escapar($nombreDemo) ?> <code><?= escapar($usuarioDemo) ?></code>
                    </button>
                </li>
            <?php endforeach ?>
        </ul>
    </details>
</section>
