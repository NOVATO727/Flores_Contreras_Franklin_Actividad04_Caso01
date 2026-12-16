<?php
declare(strict_types=1);

final class Controlador
{
    public function __construct(private RepositorioPDO $repo, private ServicioCaso $servicio, private Reloj $reloj) {}

    public function atender(): void
    {
        $metodo = $_SERVER['REQUEST_METHOD'];
        if ($metodo !== 'GET' && $metodo !== 'POST') {
            header('Allow: GET, POST');
            throw new ErrorCaso('Método no permitido.', 405);
        }
        $cuenta = isset($_SESSION['cuenta_id']) ? $this->repo->cuenta((int) $_SESSION['cuenta_id']) : null;
        if ($metodo === 'POST') {
            $this->procesarPost($cuenta);
        }
        if (!$cuenta) {
            if ($_GET !== []) {
                $this->redirigir('./');
            }
            $this->mostrar('acceso');
            return;
        }
        $vista = $_GET['vista'] ?? 'lotes';
        switch ($vista) {
            case 'lotes':
                $this->mostrar('lotes', ['cuenta' => $cuenta, 'lotes' => $this->repo->lotes((int) $cuenta['id'])]);
                break;
            case 'detalle':
                $this->mostrarDetalle($cuenta, idValido($_GET['id'] ?? null));
                break;
            case 'nuevo':
                $sedes = $this->sedesPorRol($cuenta, 'subastador');
                if ($sedes === []) {
                    throw new ErrorCaso('Tu cuenta no puede crear lotes.', 403);
                }
                $this->mostrar('nuevo', compact('cuenta', 'sedes'));
                break;
            case 'resumen':
            case 'csv':
                $this->mostrarReporte($cuenta, $vista === 'csv');
                break;
            default:
                throw new ErrorCaso('Página no encontrada.', 404);
        }
    }

    private function procesarPost(?array $cuenta): never
    {
        $accion = $_POST['accion'] ?? null;
        if (!$cuenta && $accion !== 'entrar') {
            $this->redirigir('./');
        }
        $token = $_POST['token'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['token'], $token)) {
            throw new ErrorCaso('La sesión del formulario caducó. Recarga la página.', 403);
        }
        if ($accion === 'entrar') {
            $usuario = textoValido($_POST['usuario'] ?? null, 40, 'Ingresa el usuario.');
            $clave = $_POST['clave'] ?? null;
            $registro = $this->repo->cuentaPorUsuario($usuario);
            if (!$registro || !is_string($clave) || !password_verify($clave, $registro['clave_hash'])) {
                http_response_code(403);
                $this->mostrar('acceso', ['mensaje' => 'Revisa el usuario y la contraseña.']);
                exit;
            }
            session_regenerate_id(true);
            $_SESSION = ['cuenta_id' => (int) $registro['id']];
            $this->redirigir('./');
        }
        if ($accion === 'salir') {
            $_SESSION = [];
            session_destroy();
            $this->redirigir('./');
        }
        if ($accion === 'crear') {
            $codigo = strtoupper(textoValido($_POST['codigo'] ?? null, 16, 'Escribe el código del lote.'));
            if (!preg_match('/\AL-[0-9]{3,14}\z/', $codigo)) {
                throw new ErrorCaso('Usa un código como L-020.', 422);
            }
            $id = $this->servicio->crear($cuenta, idValido($_POST['sede'] ?? null), $codigo,
                textoValido($_POST['titulo'] ?? null, 100, 'Escribe el nombre del mobiliario.'),
                importe($_POST['base'] ?? null), $this->reloj->cierre($_POST['cierre'] ?? null));
            $mensaje = 'Lote creado.';
        } else {
            $id = idValido($_POST['id'] ?? null);
            $mensaje = match ($accion) {
                'ofertar' => 'Oferta #' . $this->servicio->ofertar($cuenta, $id, importe($_POST['importe'] ?? null)) . ' registrada.',
                'cerrar' => 'Cierre confirmado. El lote quedó ' . mb_strtolower($this->servicio->cerrar($cuenta, $id)) . '.',
                'anular' => $this->anular($cuenta, $id),
                default => throw new ErrorCaso('Acción inválida.', 422),
            };
        }
        $_SESSION['aviso'] = $mensaje;
        $this->redirigir('?vista=detalle&id=' . $id);
    }

    private function anular(array $cuenta, int $id): string
    {
        $this->servicio->anular($cuenta, $id, textoValido($_POST['motivo'] ?? null, 200, 'Escribe un motivo de hasta 200 caracteres.'));
        return 'Adjudicación anulada. El resultado queda en el historial.';
    }

    private function mostrarDetalle(array $cuenta, int $id): void
    {
        $lote = $this->servicio->lote($cuenta, $id);
        $sede = (int) $lote['sede_id'];
        $gestiona = $this->servicio->permite($cuenta, $sede, 'subastador');
        $puedeOfertar = $this->servicio->permite($cuenta, $sede, 'postor');
        $veTodas = $gestiona || $this->servicio->permite($cuenta, $sede, 'auditoria');
        $ofertas = $this->repo->ofertas($id, $veTodas ? null : (int) $cuenta['id']);
        $resultado = $lote['estado'] === 'Abierto' ? null : $this->repo->resultado($id);
        $historial = $this->repo->historial($id);
        $this->mostrar('detalle', compact('cuenta','lote','gestiona','puedeOfertar','veTodas','ofertas','resultado','historial'));
    }

    private function mostrarReporte(array $cuenta, bool $csv): void
    {
        $sede = ($_GET['sede'] ?? '') === '' ? null : idValido($_GET['sede']);
        $estado = ($_GET['estado'] ?? '') === '' ? null : textoValido($_GET['estado'], 12, 'Estado inválido.');
        $filas = $this->servicio->resumen($cuenta, $sede, $estado);
        if ($csv) {
            (new ReporteCsv())->render($filas);
            return;
        }
        $sedes = $this->sedesPorRol($cuenta, 'auditoria');
        $this->mostrar('resumen', compact('cuenta','filas','sede','estado','sedes'));
    }

    private function sedesPorRol(array $cuenta, string $rol): array
    {
        return array_filter($cuenta['alcances'], static fn(array $fila): bool => $fila['rol'] === $rol);
    }

    private function mostrar(string $vista, array $datos = []): void
    {
        $relojFijo = $this->reloj->fijo();
        $ahora = $this->reloj->ahora();
        $aviso = $_SESSION['aviso'] ?? null;
        unset($_SESSION['aviso']);
        extract($datos, EXTR_SKIP);
        require __DIR__ . '/../vistas/maestra.php';
    }

    private function redirigir(string $destino): never
    {
        header('Location: ' . $destino, true, 303);
        exit;
    }
}
