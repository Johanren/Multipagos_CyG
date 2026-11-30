<main class="c-login">
  <form method="post" action="<?= e(consola_url('login')) ?>" class="c-login-caja" novalidate data-envio-unico data-normal>
    <div class="c-sello">
      <img src="<?= e(asset('img/logo.png')) ?>" alt="Multipagos C&amp;G" width="112" height="112">
      <div><span>Multipagos C&amp;G</span><strong>Consola del propietario</strong></div>
    </div>
    <p class="c-suave">Área restringida del propietario: módulos del sistema y ambientes de la base de datos (DEV, QA y producción).</p>

    <?php foreach ($avisos as $f): ?><div class="c-aviso c-aviso-<?= e($f['tipo']) ?>"><?= e($f['mensaje']) ?></div><?php endforeach; ?>
    <?php if ($error): ?><div class="c-aviso c-aviso-error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <?= Csrf::field() ?>
    <label class="c-campo"><span>Usuario de consola</span>
      <input type="text" name="usuario" value="<?= e($usuario) ?>" maxlength="40" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus></label>
    <label class="c-campo"><span>Contraseña</span>
      <input type="password" name="clave" maxlength="128" autocomplete="current-password" required></label>
    <button class="c-btn c-btn-oro" type="submit"><?= icon('lock') ?>Entrar a la consola</button>
    <p class="c-pie"><?= icon('shield') ?>3 intentos fallidos bloquean la cuenta 30 minutos. Cada acceso queda registrado.</p>
  </form>
</main>
