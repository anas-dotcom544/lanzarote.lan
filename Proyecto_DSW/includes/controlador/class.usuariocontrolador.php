<?php

class UsuarioControlador
{
    static function pintar()
    {
        $contenido = '';

        switch(Campo::val('oper'))
        {
            case 'cons':
                $contenido = self::cons();
            break;
            case 'modi':
                $contenido = self::modi();
            break;
            case 'baja':
                $contenido = self::baja();
            break;
            case 'alta':
                $contenido = self::alta();
            break;
            default:
                $contenido = self::listado();
            break;
        }

        return $contenido;
    }

    static function inicializar_elementos()
    {
        $paso               = new Hidden(['nombre' => 'paso']);
        $identificador      = new Hidden(['nombre' => 'id']);
        $nombre             = new Text(['nombre'=>'nombre']);
        $apellido1          = new Text(['nombre'=>'apellido1']);
        $apellido2          = new Text(['nombre'=>'apellido2']);
        $email              = new Email(['nombre'=>'email']);
        $fecha_nacimiento   = new Date(['nombre'=>'fecha_nacimiento']);

        Formulario::cargar_elemento($paso);
        Formulario::cargar_elemento($identificador);
        Formulario::cargar_elemento($nombre);
        Formulario::cargar_elemento($apellido1);
        Formulario::cargar_elemento($apellido2);
        Formulario::cargar_elemento($email);
        Formulario::cargar_elemento($fecha_nacimiento);
    }

    static function cons()
    {
        define("OPERACION", 'Consulta');

        $usuario = new Usuario();
        $registro = $usuario->recuperar(Campo::val('id'));

        Formulario::sincro__form_bbdd($registro);

        self::inicializar_elementos();

        Formulario::disabled(" disabled=\"disabled\" ");

        Formulario::cabecera(Template::volver(Template::baseUrl() . '/usuarios/listado/0', OPERACION . " de usuarios"));

        return '<main class="page-section"><div class="container pt-5">' . Formulario::pintar(Template::baseUrl() . '/usuarios/' . Campo::val('oper')) . '</div></main>';
    }

    static function modi()
    {

    }

    static function baja()
    {
        define("OPERACION", Idioma::lit('eliminacion'));

        $usuario = new Usuario();
        $id = Campo::val('id');
        $base = Template::baseUrl();
        $url_listado = $base . '/usuarios/listado/0';
        $url_form = $base . '/usuarios/baja/' . $id;

        if (empty($id) || !ctype_digit((string) $id))
        {
            ob_clean();
            header('Location: ' . $url_listado);
            exit;
        }

        $datos_usuario = $usuario->listado([
            'select' => 'id',
            'limit' => 1,
            'offset' => 0,
            'where' => ['id' => $id]
        ]);

        if (empty($datos_usuario['registros']))
        {
            ob_clean();
            header('Location: ' . $url_listado);
            exit;
        }

        $registro = $usuario->recuperar($id);

        Formulario::sincro__form_bbdd($registro);

        self::inicializar_elementos();

        Formulario::disabled(" disabled=\"disabled\" ");

        $cabecera = Template::volver($url_listado, OPERACION . " de usuarios");
        Formulario::cabecera($cabecera);

        if (Campo::val('paso') == '1')
        {
            $usuario->eliminar($id);

            return '<main class="page-section"><div class="container pt-5">'
                . $cabecera
                . '<div class="alert alert-success mb-5 mt-5" role="alert"><p>' . Idioma::lit('operacion_exito') . '</p></div>'
                . '</div></main>';
        }

        Campo::val('paso', 1);

        $modal_baja = '
            <button type="button" class="btn btn-primary btn-xl text-uppercase" data-bs-toggle="modal" data-bs-target="#confirmarBaja">' . OPERACION . ' de usuario</button>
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

        return '<main class="page-section"><div class="container pt-5">'
            . Formulario::pintar($url_form, false, false)
            . $modal_baja
            . '</div></main>';
    }

    static function alta()
    {
        define("OPERACION", Idioma::lit('alta'));

        $usuario = new Usuario();
        $base = Template::baseUrl();
        $url_form = $base . '/usuarios/alta';

        self::inicializar_elementos();

        Formulario::cabecera(Template::volver($base . '/usuarios/listado/0', OPERACION . " de usuarios"));

        $boton_enviar = true;
        $mensaje_exito = false;

        if (Campo::val('paso') == '1')
        {
            if (!Formulario::validacion())
            {
                $datos_insertar = array();
                $datos_insertar['nombre'] = Campo::val('nombre');
                $datos_insertar['apellido1'] = Campo::val('apellido1');
                $datos_insertar['apellido2'] = Campo::val('apellido2');
                $datos_insertar['fecha_nacimiento'] = Campo::val('fecha_nacimiento');
                $datos_insertar['email'] = Campo::val('email');

                $resultado = $usuario->insertar($datos_insertar);

                if ($resultado)
                {
                    $mensaje_exito = true;
                    $boton_enviar = false;
                }
            }
        }

        Campo::val('paso', 1);

        return '<main class="page-section"><div class="container pt-5">'
            . Formulario::pintar($url_form, $boton_enviar, $mensaje_exito)
            . '</div></main>';
    }

    static function listado()
    {
        $contenido = '';
        $usuario = new Usuario();
        $base = Template::baseUrl();
        $pagina = Campo::val('pagina');

        $datos_usuarios = $usuario->listado([
            'select' => '*',
            'limit' => TOTAL_PAGINAS_LISTADO,
            'offset' => $pagina * TOTAL_PAGINAS_LISTADO,
            'where' => null
        ]);

        $registros = $datos_usuarios['registros'];
        $total_registros = $datos_usuarios['total_registros'];
        $total_paginas = (int) ceil($total_registros / TOTAL_PAGINAS_LISTADO);

        $contenido = '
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

        if (empty($registros))
        {
            $contenido .= '<tr><td colspan="7" class="text-center py-4">No hay usuarios en esta página.</td></tr>';
        }
        else
        {
            foreach($registros as $id => $registro)
            {
                $modificacion = '<a class="btn btn-outline-primary btn-sm me-1" href="' . $base . '/usuarios/modi/' . $registro['id'] . '"><i class="bi bi-pencil-square"></i></a>';
                $baja = '<a class="btn btn-outline-danger btn-sm me-1" href="' . $base . '/usuarios/baja/' . $registro['id'] . '"><i class="bi bi-trash"></i></a>';
                $consultar = '<a class="btn btn-outline-primary btn-sm me-1" href="' . $base . '/usuarios/cons/' . $registro['id'] . '"><i class="bi bi-search"></i></a>';

                $contenido .= '
                    <tr>
                        <td>' . $registro['id'] . '</td>
                        <td>' . $registro['nombre'] . '</td>
                        <td>' . $registro['apellido1'] . '</td>
                        <td>' . $registro['apellido2'] . '</td>
                        <td>' . formato_DDMMAAAA($registro['fecha_nacimiento']) . '</td>
                        <td>' . $registro['email'] . '</td>
                        <td>' . $consultar . ' ' . $modificacion . ' ' . $baja . '</td>
                    </tr>
                ';
            }
        }

        $url_anterior = '';
        if ($pagina != "0")
        {
            $pagina_anterior = $pagina - 1;
            $url_anterior = '<li class="page-item"><a class="page-link" href="' . $base . '/usuarios/listado/' . $pagina_anterior . '">' . Idioma::lit('anterior') . '</a></li>';
        }

        $numeros_paginas = '';
        for ($numero_pagina = 0; $numero_pagina < $total_paginas; $numero_pagina++)
        {
            if ($numero_pagina === (int) $pagina)
            {
                $numeros_paginas .= '<li class="page-item active" aria-current="page"><span class="page-link">' . ($numero_pagina + 1) . '</span></li>';
            }
            else
            {
                $numeros_paginas .= '<li class="page-item"><a class="page-link" href="' . $base . '/usuarios/listado/' . $numero_pagina . '">' . ($numero_pagina + 1) . '</a></li>';
            }
        }

        $url_siguiente = '';
        if ($total_registros > (($pagina + 1) * TOTAL_PAGINAS_LISTADO))
        {
            $pagina_siguiente = $pagina + 1;
            $url_siguiente = '<li class="page-item"><a class="page-link" href="' . $base . '/usuarios/listado/' . $pagina_siguiente . '">' . Idioma::lit('siguiente') . '</a></li>';
        }

        $contenido .= '
                            </tbody>
                        </table>
                    </div>
                    <nav aria-label="Paginación de usuarios">
                        <ul class="pagination justify-content-center">
                            ' . $url_anterior . '
                            ' . $numeros_paginas . '
                            ' . $url_siguiente . '
                        </ul>
                    </nav>
                </div>
            </main>
        ';

        return $contenido;
    }
}
