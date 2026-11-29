<?php
declare(strict_types=1);

/*
 * La carpeta php/ contiene una página por módulo. index.php solo redirige a
 * home.php para que http://.../php/ también funcione.
 */

header('Location: home.php', true, 302);
exit;
