<div class="login">
  <section class="login-marca login-marca-img">
    <img class="login-logo" src="<?= e(asset('img/logo.png')) ?>" alt="Multipagos C&amp;G" width="168" height="168">
    <h1>Sistema de<br><em>gestión operativa</em></h1>
    <p></p>
    <?php
    // Mapa de módulos en HTML (texto nítido en cualquier pantalla; antes era una imagen reducida)
    $izq = [['sliders', 'Parametrización', 'Servicios, productos y categorías configurados en un solo lugar.'],
            ['bag', 'Ventas', 'Transacciones financieras, otros servicios y venta de artículos con tarifa automática.'],
            ['boxes', 'Inventario', 'Entradas, salidas, ajustes y alertas de stock mínimo en tiempo real.']];
    $der = [['cash', 'Caja', 'Arqueo diario por plataforma y denominación, con semáforo verde o rojo.'],
            ['chart', 'PyG', 'Ventas frente a gastos y el resultado del mes, siempre actualizado.'],
            ['list', 'Reportes', 'Reportes por período y utilidad, listos para exportar a Excel o PDF.']];
    $tarjeta = function ($m, $lado) {
        return '<li class="mapa-mod mapa-' . $lado . '">' . icon($m[0], 'mapa-ico') . '<div><strong>' . e($m[1]) . '</strong><span>' . e($m[2]) . '</span></div></li>';
    };
    ?>
    <div class="mapa" aria-label="Módulos del sistema">
      <div class="mapa-tit">Todo tu negocio en <mark>una sola herramienta</mark></div>
      <div class="mapa-sub">Sistema de Gestión Operativa · Multipagos C&amp;G</div>
      <div class="mapa-cuerpo">
        <ul class="mapa-col"><?php foreach ($izq as $m) { echo $tarjeta($m, 'izq'); } ?></ul>
        <div class="mapa-hub"><span class="mapa-hub-ico"><?= icon('grid') ?></span><strong>Sistema de Gestión Operativa</strong><small>6 módulos conectados</small></div>
        <ul class="mapa-col"><?php foreach ($der as $m) { echo $tarjeta($m, 'der'); } ?></ul>
      </div>
      <ul class="mapa-pie"><li>Información centralizada</li><li>Cálculos automáticos</li><li>Alertas oportunas</li><li>Trazabilidad</li></ul>
    </div>
  </section>

  <section class="login-form">
    <form method="post" action="<?= e(url('login')) ?>" class="tarjeta-login" autocomplete="on" novalidate data-envio-unico data-normal>
      <span class="sobre">Acceso del personal</span>
      <h2>Ingresar</h2>
      <p class="suave">Use el usuario asignado por el administrador.</p>

      <?php foreach ($avisos as $f): ?>
        <div class="aviso aviso-<?= e($f['tipo']) ?>"><?= icon('alert') ?><span><?= e($f['mensaje']) ?></span></div>
      <?php endforeach; ?>
      <?php if ($error): ?>
        <div class="aviso aviso-error" role="alert"><?= icon('x') ?><span><?= e($error) ?></span></div>
      <?php endif; ?>

      <?= Csrf::field() ?>
      <label class="campo">
        <span>Usuario</span>
        <input type="text" name="usuario" value="<?= e($usuario) ?>" maxlength="40" autocomplete="username"
               autocapitalize="none" spellcheck="false" required autofocus>
      </label>
      <label class="campo">
        <span>Contraseña</span>
        <span class="con-boton">
          <input type="password" name="clave" maxlength="128" autocomplete="current-password" required data-clave>
          <button type="button" class="ver-clave" data-ver-clave aria-label="Mostrar contraseña" title="Mostrar contraseña"><?= icon('eye') ?></button>
        </span>
      </label>
      <button class="btn btn-primario btn-bloque" type="submit"><?= icon('lock') ?>Ingresar</button>
      <p class="nota-seg"><?= icon('shield') ?>Conexión protegida. Tras 5 intentos fallidos la cuenta se bloquea 15 minutos.</p>
    </form>
  </section>
</div>
