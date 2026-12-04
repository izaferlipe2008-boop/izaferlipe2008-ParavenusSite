<?php
/**
 * Guarda das páginas internas. Coloque na PRIMEIRA linha de cada página:
 *     na raiz do site:   <?php require __DIR__.'/inc/protege.php'; ?>
 *     dentro de jogo/:   <?php require __DIR__.'/../inc/protege.php'; ?>
 * Sem login, o visitante é mandado para login.php e nada da página é enviado.
 */
require_once __DIR__ . '/sessao.php';

// impede que o botão "Voltar" mostre página interna em cache depois de sair
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

if (!usuario_logado()) {
    // descobre o endereço do login a partir da pasta do site (funciona na raiz e em subpastas como jogo/)
    $raiz = realpath(__DIR__ . '/..');
    $doc  = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $web  = '';
    if ($raiz && $doc && strncasecmp(str_replace('\\', '/', $raiz), str_replace('\\', '/', $doc), strlen($doc)) === 0) {
        $web = substr(str_replace('\\', '/', $raiz), strlen(str_replace('\\', '/', $doc)));
    }
    header('Location: ' . rtrim($web, '/') . '/login.php');
    exit;
}
