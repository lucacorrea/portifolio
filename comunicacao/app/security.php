<?php
declare(strict_types=1);
const ROLE_LABELS = [
 'recepcao'=>'Recepção','admin'=>'Admin','influencer'=>'Influencer',
 'editor_video'=>'Editor de vídeo','secretario'=>'Secretário',
 'social_media'=>'Social Media','diretor'=>'Diretor','suporte'=>'Suporte técnico'
];
function h(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function normalizedEmail(string $v): string {return strtolower(trim($v));}
function validEmail(string $v): bool {return strlen($v)<=254 && filter_var($v,FILTER_VALIDATE_EMAIL)!==false;}
function validPassword(string $v): bool {return strlen($v)>=12 && strlen($v)<=72 && !str_contains($v,"\0");}
function operationalRole(string $v): bool {return isset(ROLE_LABELS[$v]) && $v!=='suporte';}
function allows(string $role,string $action): bool {
 return match($action){'accounts','audit'=>$role==='suporte','workspace'=>operationalRole($role),default=>false};
}
function csrfToken(): string {return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));}
function csrfValid(mixed $token): bool {return is_string($token)&&isset($_SESSION['csrf'])&&hash_equals($_SESSION['csrf'],$token);}
function expiredSession(array $session,int $now): bool {
 return !isset($session['issued'],$session['seen']) || $now-(int)$session['seen']>1800 || $now-(int)$session['issued']>28800;
}
function rotateIdentity(array $u): void {
 session_regenerate_id(true);
 $_SESSION=['uid'=>(int)$u['id'],'auth_version'=>(string)$u['auth_version'],'issued'=>time(),'seen'=>time()];
 csrfToken();
}
function endIdentity(): void {$_SESSION=[];session_regenerate_id(true);csrfToken();}
function field(string $name): string {return is_string($_POST[$name]??null)?$_POST[$name]:'';}
function flash(string $message): void {$_SESSION['flash']=$message;}
function takeFlash(): string {$m=(string)($_SESSION['flash']??'');unset($_SESSION['flash']);return $m;}
function redirectHome(): never {header('Location: index.php',true,303);exit;}
function passwordAlgorithm(): string|int {return defined('PASSWORD_ARGON2ID')?PASSWORD_ARGON2ID:PASSWORD_BCRYPT;}
function passwordOptions(): array {return defined('PASSWORD_ARGON2ID')?['memory_cost'=>65536,'time_cost'=>3,'threads'=>1]:['cost'=>12];}
function securePasswordHash(string $password): string {return password_hash($password,passwordAlgorithm(),passwordOptions());}
