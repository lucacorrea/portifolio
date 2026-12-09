<?php
// Vista privada: somente o controlador pode renderizar o formulário.
if(!defined('SECOM_LOGIN_ENTRY')||!isset($message)||!empty($u))return;
?>
<main class="login secom-login">
  <section class="intro login-intro" aria-label="Identidade institucional">
    <div class="login-brand">
      <span class="login-mark" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="13" height="14" rx="3"/><path d="m16 10 5-3v10l-5-3M7 12h5M9.5 9.5v5"/></svg></span>
      <div><strong class="brand">SECOM</strong><small>Prefeitura Municipal de Coari</small></div>
    </div>
    <div class="login-intro-copy"><p class="login-kicker">SECRETARIA MUNICIPAL DE COMUNICAÇÃO</p><h1>Da solicitação<br>à publicação.</h1><p>Gestão integrada da produção, das equipes e dos materiais de comunicação institucional.</p>
      <div class="login-stages" aria-label="Fluxo de comunicação"><span>01 · Planejamento</span><span>02 · Captação</span><span>03 · Aprovação</span><span>04 · Publicação</span></div>
    </div>
    <small class="login-version">SECOM · Ambiente de homologação · D02</small>
  </section>
  <section class="login-side" aria-labelledby="login-heading">
    <div class="login-box">
      <p class="eyebrow">ACESSO INSTITUCIONAL</p>
      <h1 id="login-heading">Entrar no SECOM</h1>
      <p>Informe seu e-mail e sua senha para acessar seu ambiente de trabalho.</p>
      <?php if($message): ?><div class="notice" role="status" aria-live="polite"><?=h($message)?></div><?php endif; ?>
      <form method="post" action="login.php">
        <?php actionInput('login'); ?>
        <label for="login-email">E-mail<input id="login-email" type="email" name="email" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" maxlength="254" placeholder="Digite seu e-mail" required></label>
        <label for="login-password">Senha</label>
        <div class="login-password-wrap"><input id="login-password" type="password" name="password" autocomplete="current-password" maxlength="72" placeholder="Digite sua senha" required><button type="button" class="login-toggle" data-password-toggle="login-password" aria-controls="login-password" aria-pressed="false" hidden>Mostrar</button></div>
        <button class="btn primary login-submit" type="submit">Entrar no sistema <span aria-hidden="true">→</span></button>
      </form>
      <div class="login-help"><b>Precisa de acesso ou esqueceu a senha?</b><small>Entre em contato com o Suporte do SECOM. As contas são cadastradas pela equipe responsável.</small></div>
      <small class="login-warning">Ambiente de testes. Não insira dados institucionais antes da homologação.</small>
    </div>
    <footer class="login-footer">Direitos reservados à Prefeitura Municipal de Coari</footer>
  </section>
</main>
