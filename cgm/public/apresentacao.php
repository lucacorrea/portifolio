<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/apresentacao.php';
try {
    $u = require_login();
    require_admin($u); // Perfil autenticado no banco, não o ambiente visual.
    header('Content-Type: text/html; charset=utf-8');
    render_presentation();
} catch (HttpError $e) {
    http_response_code($e->httpCode);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'A apresentação é exclusiva do suporte técnico.';
} catch (Throwable $e) {
    error_log('[CGM360 apresentação] '.$e);
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Não foi possível carregar a apresentação. Tente novamente.';
}
