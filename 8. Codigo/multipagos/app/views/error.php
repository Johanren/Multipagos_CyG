<?php
$enLayout = !empty($enLayout);
$volver = isset($volver) ? $volver : url();
?>
<section class="error-pag<?= $enLayout ? '' : ' error-solo' ?>">
  <div class="error-sello"><?= icon($codigo === 423 ? 'power' : ($codigo === 403 ? 'lock' : 'alert')) ?></div>
  <span class="error-codigo"><?= e($codigo) ?></span>
  <h2><?= e($titulo) ?></h2>
  <p><?= e($mensaje) ?></p>
  <a class="btn btn-primario" href="<?= e($volver) ?>"><?= icon('back') ?>Volver al inicio</a>
</section>
