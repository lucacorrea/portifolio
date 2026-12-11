<?php
// Endereço legado: mantém favoritos e links anteriores funcionando.
header('Location: ../index.php'.($_GET ? '?'.http_build_query($_GET) : ''), true, 307);
exit;
