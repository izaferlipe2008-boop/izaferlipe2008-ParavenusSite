<?php
/** Inicia a sessão com cookie seguro. Incluído por todas as páginas e APIs. */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,      // JS não lê o cookie
        'samesite' => 'Lax',     // protege contra envio vindo de outros sites
    ]);
    session_start();
}

function usuario_logado(): bool
{
    return !empty($_SESSION['id_usuario']);
}

/** Grava o usuário na sessão (troca o ID da sessão para evitar fixação). */
function iniciar_sessao_usuario(int $id, string $nome): void
{
    session_regenerate_id(true);
    $_SESSION['id_usuario'] = $id;
    $_SESSION['nome']       = $nome;
}
