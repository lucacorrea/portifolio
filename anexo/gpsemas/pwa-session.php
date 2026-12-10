<?php
require_once __DIR__ . '/api_auth.php';
$user = gpsApiRequireLogin();
gpsApiRequireMethod('GET');
if (empty($_SESSION['gps_rota_csrf'])) {
    $_SESSION['gps_rota_csrf'] = bin2hex(random_bytes(32));
}
gpsApiResponse(200, ['status'=>'success', 'owner'=>gpsPwaOwner($user), 'csrf'=>$_SESSION['gps_rota_csrf']]);
