<?php
/**
 * Validación de formularios con mensajes por campo (sección 10.1).
 */
class Validator
{
    private $datos;
    private $errores = [];

    public function __construct(array $datos)
    {
        $this->datos = $datos;
    }

    public function valor($campo)
    {
        return isset($this->datos[$campo]) ? $this->datos[$campo] : '';
    }

    public function requerido($campo, $etiqueta)
    {
        if (trim((string) $this->valor($campo)) === '') {
            $this->error($campo, "$etiqueta es obligatorio.");
        }
        return $this;
    }

    public function max($campo, $max, $etiqueta)
    {
        if (largo($this->valor($campo)) > $max) {
            $this->error($campo, "$etiqueta admite máximo $max caracteres.");
        }
        return $this;
    }

    public function min($campo, $min, $etiqueta)
    {
        $v = (string) $this->valor($campo);
        if ($v !== '' && largo($v) < $min) {
            $this->error($campo, "$etiqueta debe tener al menos $min caracteres.");
        }
        return $this;
    }

    public function en($campo, array $opciones, $etiqueta)
    {
        if (!in_array($this->valor($campo), $opciones, true)) {
            $this->error($campo, "Seleccione un valor válido para $etiqueta.");
        }
        return $this;
    }

    public function patron($campo, $regex, $mensaje)
    {
        $v = (string) $this->valor($campo);
        if ($v !== '' && !preg_match($regex, $v)) {
            $this->error($campo, $mensaje);
        }
        return $this;
    }

    public function correo($campo, $etiqueta)
    {
        $v = (string) $this->valor($campo);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->error($campo, "$etiqueta no es un correo válido.");
        }
        return $this;
    }

    public function error($campo, $mensaje)
    {
        if (!isset($this->errores[$campo])) {
            $this->errores[$campo] = $mensaje;
        }
        return $this;
    }

    public function ok()
    {
        return empty($this->errores);
    }

    public function errores()
    {
        return $this->errores;
    }
}
