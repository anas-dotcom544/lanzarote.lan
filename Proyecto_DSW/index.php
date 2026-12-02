<?php

require_once __DIR__ . '/includes/general.php';

$seccion = $_GET['seccion'] ?? '';
$esListadoUsuarios = ($seccion === 'usuarios');


echo Template::header(
    $esListadoUsuarios ? 'Usuarios - Lanzarote' : 'Lanzarote',
    '',
    $esListadoUsuarios
);

$usuario = new Usuario();

switch ($seccion) {
    case 'usuarios':
        $base = Template::baseUrl();
        $url_form = $base . '/usuarios/' . Campo::val('oper');

        switch (Campo::val('oper')) {
            case 'baja':
                $operacion = Idioma::lit('eliminacion');
                $id = Campo::val('pagina');

            case 'modi':
                $operacion = empty($operacion) ? Idioma::lit('modificacion') : $operacion;
                $id = Campo::val('pagina');
                $url_form = $base . '/usuarios/' . Campo::val('oper') . '/' . $id;

            case 'alta':
                $operacion = empty($operacion) ? Idioma::lit('alta') : $operacion;
                define('OPERACION', $operacion);

                if (Campo::val('oper') == 'baja') {
                    $boton_alta = '<button type="button" class="btn btn-primary btn-xl text-uppercase" data-bs-toggle="modal" data-bs-target="#confirmarBaja">' . OPERACION . ' de usuario</button>';
                } else {
                    $boton_alta = '<input type="submit" class="btn btn-primary btn-xl text-uppercase" value="' . OPERACION . ' de usuario" />';
                }
                $disabled = (Campo::val('oper') == 'baja') ? ' readonly="readonly" ' : '';
                $mensaje_exito = '';

                $paso = new Hidden(['nombre' => 'paso']);
                $identificador = new Hidden(['nombre' => 'id']);
                $nombre = new Text(['nombre' => 'nombre', 'disabled' => $disabled]);
                $apellido1 = new Text(['nombre' => 'apellido1', 'disabled' => $disabled]);
                $apellido2 = new Text(['nombre' => 'apellido2', 'disabled' => $disabled]);
                $email = new Email(['nombre' => 'email', 'disabled' => $disabled]);
                $fecha_nacimiento = new Date(['nombre' => 'fecha_nacimiento', 'disabled' => $disabled]);

                Formulario::cargar_elemento($paso);
                Formulario::cargar_elemento($identificador);
                Formulario::cargar_elemento($nombre);
                Formulario::cargar_elemento($apellido1);
                Formulario::cargar_elemento($apellido2);
                Formulario::cargar_elemento($email);
                Formulario::cargar_elemento($fecha_nacimiento);

                if (Campo::val('paso') == '1') {
                    if (!Formulario::validacion()) {
                        $mensaje_exito = '
                            <div class="alert alert-success mb-5 mt-5" role="alert">
                                <p>' . Idioma::lit('operacion_exito') . '</p>
                            </div>
                        ';
                        $boton_alta = '';

                        switch (Campo::val('oper')) {
                            case 'alta':
                                $datos_insertar = array();
                                $datos_insertar['nombre'] = Campo::val('nombre');
                                $datos_insertar['apellido1'] = Campo::val('apellido1');
                                $datos_insertar['apellido2'] = Campo::val('apellido2');
                                $datos_insertar['fecha_nacimiento'] = Campo::val('fecha_nacimiento');
                                $datos_insertar['email'] = Campo::val('email');

                                $usuario->insertar($datos_insertar);
                                break;

                            case 'modi':
                                $datos_modificar = array();
                                $datos_modificar['nombre'] = Campo::val('nombre');
                                $datos_modificar['apellido1'] = Campo::val('apellido1');
                                $datos_modificar['apellido2'] = Campo::val('apellido2');
                                $datos_modificar['fecha_nacimiento'] = Campo::val('fecha_nacimiento');
                                $datos_modificar['email'] = Campo::val('email');

                                $usuario->modificar($datos_modificar, $id);
                                break;

                            case 'baja':
                                $usuario->eliminar(Campo::val('id'));

                                ob_clean();
                                header('Location: ' . $base . '/usuarios/listado/0');
                                exit;
                        }
                    }
                } elseif (!empty($id)) {
                    
                    $usuario->sincronizar_con_campo($id);
                }

                Campo::val('paso', 1);

                $modal_baja = '';
                if (Campo::val('oper') == 'baja') {
                    $modal_baja = '
                        <div class="modal fade" id="confirmarBaja" tabindex="-1" aria-labelledby="confirmarBajaLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="confirmarBajaLabel">' . Idioma::lit('confirmar_eliminacion') . '</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="' . Idioma::lit('cancelar') . '"></button>
                                    </div>
                                    <div class="modal-body">' . Idioma::lit('mensaje_confirmar_eliminacion') . '</div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . Idioma::lit('cancelar') . '</button>
                                        <button type="submit" class="btn btn-danger" form="formGeneral">' . Idioma::lit('eliminar') . '</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    ';
                }

                echo '
                    <main class="page-section">
                        <div class="container pt-5">
                            <a href="' . $base . '/usuarios/listado/0" class="btn btn-secondary mb-5">Volver</a>
                            <h1 class="text-center text-uppercase mb-4">' . OPERACION . ' de usuarios</h1>
                            ' . Formulario::pintar($url_form, $boton_alta, $mensaje_exito) . $modal_baja . '
                        </div>
                    </main>
                ';
                break;

            default:
                
                $valorPagina = $_GET['pagina'] ?? 0;
                $pagina = filter_var(
                    $valorPagina,
                    FILTER_VALIDATE_INT,
                    ['options' => [
                        'min_range' => 0,
                        'max_range' => intdiv(PHP_INT_MAX, TOTAL_PAGINAS_LISTADO),
                    ]]
                );
                if ($pagina === false) {
                    $pagina = 0;
                }

                $porPagina = TOTAL_PAGINAS_LISTADO;
                $offset = $pagina * $porPagina;

                $datos_usuarios = $usuario->listado([
                    'select' => '*',
                    'limit' => $porPagina,
                    'offset' => $offset,
                    'where' => null
                ]);

                $totalUsuarios = (int) $datos_usuarios['total_registros'];
                $totalPaginas = (int) ceil($totalUsuarios / $porPagina);

                if ($totalPaginas === 0) {
                    $pagina = 0;
                } elseif ($pagina >= $totalPaginas) {
                    $pagina = $totalPaginas - 1;
                    $offset = $pagina * $porPagina;

                    $datos_usuarios = $usuario->listado([
                        'select' => '*',
                        'limit' => $porPagina,
                        'offset' => $offset,
                        'where' => null
                    ]);
                }

                $usuarios = $datos_usuarios['registros'];

                echo '
                    <main class="page-section">
                        <div class="container pt-5">
                            <h1 class="text-center text-uppercase mb-4">' . Idioma::lit('usuarios') . '</h1>
                            <a href="' . $base . '/usuarios/alta" class="btn btn-primary mb-4">' . Idioma::lit('alta_usuario') . '</a>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle">
                                    <thead class="table-dark">
                                        <tr>
                                            <th scope="col">ID</th>
                                            <th scope="col">' . Idioma::lit('nombre') . '</th>
                                            <th scope="col">' . Idioma::lit('apellido1') . '</th>
                                            <th scope="col">' . Idioma::lit('apellido2') . '</th>
                                            <th scope="col">' . Idioma::lit('fecha_nacimiento') . '</th>
                                            <th scope="col">' . Idioma::lit('email') . '</th>
                                            <th scope="col">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                ';

                if (empty($usuarios)) {
                    echo '<tr><td colspan="7" class="text-center py-4">No hay usuarios en esta página.</td></tr>';
                } else {
                    foreach ($usuarios as $registro) {
                        $idUsuario = (int) $registro['id'];
                        echo '<tr>';

                        foreach (['id', 'nombre', 'apellido1', 'apellido2', 'fecha_nacimiento', 'email'] as $campo) {
                            echo '<td>' . htmlspecialchars(
                                (string) ($registro[$campo] ?? ''),
                                ENT_QUOTES | ENT_SUBSTITUTE,
                                'UTF-8'
                            ) . '</td>';
                        }

                        echo '<td>
                                <a class="btn btn-outline-primary btn-sm me-1 d-inline-flex align-items-center justify-content-center"
                                   style="width: 36px; height: 36px;"
                                   href="' . $base . '/usuarios/modi/' . $idUsuario . '"
                                   title="Modificar usuario">
                                    <i class="bi bi-pencil-square fs-5"></i>
                                </a>
                                <a class="btn btn-outline-danger btn-sm d-inline-flex align-items-center justify-content-center"
                                   style="width: 36px; height: 36px;"
                                   href="' . $base . '/usuarios/baja/' . $idUsuario . '"
                                   title="Eliminar usuario">
                                    <i class="bi bi-trash fs-5"></i>
                                </a>
                            </td>';

                        echo '</tr>';
                    }
                }

                echo '
                                </tbody>
                            </table>
                        </div>
                        <nav aria-label="Paginación de usuarios">
                            <ul class="pagination justify-content-center">
                ';

                if ($pagina > 0) {
                    $paginaAnterior = $pagina - 1;
                    echo '<li class="page-item"><a class="page-link" href="' . $base . '/usuarios/listado/'
                        . $paginaAnterior . '">' . Idioma::lit('anterior') . '</a></li>';
                }

                for ($numeroPagina = 0; $numeroPagina < $totalPaginas; $numeroPagina++) {
                    if ($numeroPagina === $pagina) {
                        echo '<li class="page-item active" aria-current="page">'
                            . '<span class="page-link">' . ($numeroPagina + 1) . '</span></li>';
                    } else {
                        echo '<li class="page-item"><a class="page-link" href="' . $base
                            . '/usuarios/listado/' . $numeroPagina . '">'
                            . ($numeroPagina + 1) . '</a></li>';
                    }
                }

                if ($pagina < $totalPaginas - 1) {
                    $paginaSiguiente = $pagina + 1;
                    echo '<li class="page-item"><a class="page-link" href="' . $base . '/usuarios/listado/'
                        . $paginaSiguiente . '">' . Idioma::lit('siguiente') . '</a></li>';
                }

                echo '
                            </ul>
                        </nav>
                    </div>
                </main>
                ';
                break;
        }
        break;

    default:
        
        echo '
            <header class="masthead">
                <div class="container">
                    <div class="masthead-subheading">¡Bienvenido!</div>
                    <div class="masthead-heading text-uppercase">Un placer tenerte aqui</div>
                    <a class="btn btn-primary btn-xl text-uppercase" href="'
                    . Template::baseUrl() . '/usuarios/listado/0">Ver usuarios</a>
                </div>
            </header>
        ';
        break;
}

echo Template::footer();

?>
