<?php

class PortadaControlador
{
    static function pintar()
    {
        return '
            <header class="masthead">
                <div class="container">
                    <div class="masthead-subheading">¡Bienvenido!</div>
                    <div class="masthead-heading text-uppercase">Un placer tenerte aqui</div>
                    <a class="btn btn-primary btn-xl text-uppercase" href="' . Template::baseUrl() . '/usuarios/listado/0">Ver usuarios</a>
                </div>
            </header>
        ';
    }
}
