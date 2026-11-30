<?php
/**
 * Cliente HTTP con cookies propias (simula un navegador) para pruebas de integración.
 */
class Cliente
{
    private $base;
    private $cookies = [];
    public $estado = 0;
    public $cuerpo = '';
    public $encabezados = [];
    public $ubicacion = null;
    public $origen = null;

    public function __construct($base)
    {
        $this->base = rtrim($base, '/');
    }

    public function url($ruta)
    {
        return preg_match('#^https?://#', $ruta) ? $ruta : $this->base . '/' . ltrim($ruta, '/');
    }

    public function pedir($metodo, $ruta, array $datos = null, $seguir = true, array $extra = [])
    {
        $url = $this->url($ruta);
        for ($saltos = 0; $saltos < 6; $saltos++) {
            $ch = curl_init($url);
            $hdr = [];
            if ($this->cookies) {
                $pares = [];
                foreach ($this->cookies as $k => $v) {
                    $pares[] = $k . '=' . $v;
                }
                $hdr[] = 'Cookie: ' . implode('; ', $pares);
            }
            if ($this->origen) {
                $hdr[] = 'Origin: ' . $this->origen;
            }
            $hdr = array_merge($hdr, $extra);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_CUSTOMREQUEST => $metodo,
                CURLOPT_HTTPHEADER => $hdr, CURLOPT_USERAGENT => 'PruebasIntegracion/1.0', CURLOPT_TIMEOUT => 30,
            ]);
            if ($datos !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($datos));
            }
            $resp = curl_exec($ch);
            if ($resp === false) {
                throw new Exception('Error HTTP: ' . curl_error($ch));
            }
            $tam = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $this->estado = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            $crudo = substr($resp, 0, $tam);
            $this->cuerpo = substr($resp, $tam);
            $this->encabezados = [];
            foreach (preg_split('/\r\n/', $crudo) as $l) {
                if (strpos($l, ':') !== false) {
                    list($k, $v) = explode(':', $l, 2);
                    $this->encabezados[strtolower(trim($k))][] = trim($v);
                    if (strtolower(trim($k)) === 'set-cookie' && preg_match('/^([^=]+)=([^;]*)/', trim($v), $m)) {
                        if ($m[2] === '' || $m[2] === 'deleted' || stripos($v, 'Max-Age=0') !== false) {
                            unset($this->cookies[$m[1]]);
                        } else {
                            $this->cookies[$m[1]] = $m[2];
                        }
                    }
                }
            }
            $this->ubicacion = isset($this->encabezados['location']) ? end($this->encabezados['location']) : null;
            if (!$seguir || !$this->ubicacion || $this->estado < 300 || $this->estado >= 400) {
                return $this;
            }
            $url = preg_match('#^https?://#', $this->ubicacion) ? $this->ubicacion
                : preg_replace('#^(https?://[^/]+).*$#', '$1', $this->base) . $this->ubicacion;
            $metodo = 'GET';
            $datos = null;
        }
        return $this;
    }

    public function get($ruta, $seguir = true)
    {
        return $this->pedir('GET', $ruta, null, $seguir);
    }

    public function post($ruta, array $datos, $seguir = true)
    {
        return $this->pedir('POST', $ruta, $datos, $seguir);
    }

    /** Lee los tokens ocultos (_csrf, _nonce) del formulario cuyo action contiene $accion. */
    public function tokens($accion = null)
    {
        $html = $this->cuerpo;
        if ($accion !== null) {
            $pos = strpos($html, $accion);
            if ($pos === false) {
                throw new Exception('Formulario no encontrado: ' . $accion);
            }
            $html = substr($html, $pos);
        }
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $c);
        preg_match('/name="_nonce" value="([a-f0-9]+)"/', $html, $n);
        if (!$c || !$n) {
            throw new Exception('No se encontraron tokens del formulario');
        }
        return ['_csrf' => $c[1], '_nonce' => $n[1]];
    }

    public function encabezado($nombre)
    {
        $n = strtolower($nombre);
        return isset($this->encabezados[$n]) ? implode(' | ', $this->encabezados[$n]) : null;
    }

    public function cookie($nombre)
    {
        return isset($this->cookies[$nombre]) ? $this->cookies[$nombre] : null;
    }

    public function fijarCookie($nombre, $valor)
    {
        $this->cookies[$nombre] = $valor;
    }

    public function ingresar($usuario, $clave, $consola = false)
    {
        $ruta = $consola ? 'consola/index.php?a=login' : 'index.php?r=login';
        $this->get($ruta);
        return $this->post($ruta, $this->tokens() + ['usuario' => $usuario, 'clave' => $clave]);
    }
}
