<?php
$tituloPagina = isset($tituloPagina) ? $tituloPagina : 'Multipagos C&G';
$claseCuerpo = isset($claseCuerpo) ? $claseCuerpo : 'simple';
$hoja = isset($hoja) ? $hoja : 'css/app.css';
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($tituloPagina) ?> · Multipagos C&amp;G</title>
<link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:ital,wght@0,600;0,700;0,800;0,900;1,700;1,800;1,900&family=Manrope:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?php if ($hoja !== 'css/app.css'): ?><link rel="stylesheet" href="<?= e(asset($hoja)) ?>"><?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="<?= e($claseCuerpo) ?>">
<?= $contenido ?>
</body>
</html>
