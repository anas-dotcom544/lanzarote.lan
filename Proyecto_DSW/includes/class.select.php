<?php

class Select extends Elemento
{

    function __construct($datos=[])
    {
        $datos['type'] = 'select';
        parent::__construct($datos);
        $this->error = False;
        
    }

    function validar()
    {
        $valor = (string) Campo::val($this->nombre);
        $valido = False;

        if($this->options)
        {
            foreach($this->options as $clave => $literal)
            {
                if($valor !== '' && $valor === (string) $clave)
                    $valido = True;
            }
        }

        if(!$valido)
        {
            $this->error = True;

            Formulario::$numero_errores++;
        }
    }

    function pintar()
    {
        $this->previo_pintar();

        $valor = (string) Campo::val($this->nombre);
        $options = '<option value="">' . Idioma::lit('placeholder_' . $this->nombre) .'</option>';

        if($this->options)
        {
            foreach($this->options as $clave => $literal)
            {
                $selected = $valor === (string) $clave ? 'selected="selected"' : '';

                $options .= '<option value="' . htmlspecialchars($clave) . '" ' . $selected.'>' . htmlspecialchars($literal) . '</option>';
            }
        }

        $disabled = $this->disabled ? 'disabled="disabled"' : '';

        return "
            {$this->previo_envoltorio}
            <select {$disabled} name=\"{$this->nombre}\" class=\"form-control\" id=\id{$this->nombre}\">
                {$options}
            </select>
            {$this->literal_error}
            {$this->post_envoltorio}    
        ";
    }

}