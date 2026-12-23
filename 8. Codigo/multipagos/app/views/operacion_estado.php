<?php
/**
 * Ventana para anular o volver a habilitar una operación (solo Administrador).
 * Variables: $accionUrl, $volver, $estado (1 vigente / 0 anulado), $campos [etiqueta => valor], $aviso, $errores, $motivo
 */
$anular = (int) $estado === 1;
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e($accionUrl) ?>" novalidate data-envio-unico
        data-confirmar="<?= $anular ? '¿Anular este registro? Dejará de sumar en los totales y reportes.' : '¿Volver a habilitar este registro? Sumará de nuevo en los totales y reportes.' ?>">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2><?= $anular ? 'Anular registro' : 'Habilitar registro' ?></h2>
      <span class="estado estado-<?= $anular ? 'on' : 'off' ?>"><?= $anular ? 'Vigente' : 'Anulado' ?></span></header>
    <dl class="datos">
      <?php foreach ($campos as $etq => $valor): ?><div><dt><?= e($etq) ?></dt><dd><?= e($valor) ?></dd></div><?php endforeach; ?>
    </dl>
    <?php if (!empty($aviso)): ?><div class="aviso aviso-aviso"><?= icon('alert') ?><span><?= e($aviso) ?></span></div><?php endif; ?>
    <label class="campo<?= err_clase($errores, 'motivo') ?>"><span>Motivo *</span>
      <textarea name="motivo" rows="2" maxlength="300" required data-contador placeholder="<?= $anular ? 'Ej. El cajero lo registró por equivocación' : 'Ej. Se anuló por error' ?>"><?= e($motivo) ?></textarea>
      <?= err_msg($errores, 'motivo') ?><?= err_msg($errores, 'estado') ?></label>
    <div class="form-botones">
      <button class="btn <?= $anular ? 'btn-primario' : 'btn-exito-solido' ?>" type="submit"><?= icon($anular ? 'ban' : 'refresh') ?><?= $anular ? 'Anular' : 'Habilitar' ?></button>
      <a class="btn btn-suave" data-cancelar href="<?= e($volver) ?>">Cancelar</a>
    </div>
    <p class="suave">El registro no se elimina: queda en el historial marcado como anulado, deja de sumar en los totales, reportes, arqueo y PYG, y la acción queda en la bitácora con su motivo.</p>
  </form>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
</div>
