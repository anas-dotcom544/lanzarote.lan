<?php

require_once __DIR__ . '/includes/general.php';

echo Template::header(
    Campo::val('seccion') == 'usuarios' ? 'Usuarios - Lanzarote' : 'Lanzarote',
    '',
    Campo::val('seccion') == 'usuarios'
);

echo Template::seccion();

echo Template::footer();

?>
