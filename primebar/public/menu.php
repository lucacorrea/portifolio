<?php
// Preserva os QR Codes impressos nas versões anteriores.
header('Location: ../menu.php'.($_GET ? '?'.http_build_query($_GET) : ''), true, 307);
exit;
