<?php /** @var array $filtros  @var array $errF */ ?>
<label class="campo campo-corto<?= err_clase($errF, 'desde') ?>"><span>Desde</span>
  <input type="date" name="desde" value="<?= e($filtros['desde']) ?>" max="<?= e(date('Y-m-d')) ?>"><?= err_msg($errF, 'desde') ?></label>
<label class="campo campo-corto<?= err_clase($errF, 'hasta') ?>"><span>Hasta</span>
  <input type="date" name="hasta" value="<?= e($filtros['hasta']) ?>" max="<?= e(date('Y-m-d')) ?>"><?= err_msg($errF, 'hasta') ?></label>
