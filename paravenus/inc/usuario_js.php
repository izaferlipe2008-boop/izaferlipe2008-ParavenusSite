<?php
/** Entrega os dados da usuária logada para o cabeçalho (site.js). Vai logo antes de <script src="site.js">. */
require_once __DIR__ . '/perfil.php';
$p = perfil_atual();
$u = [
    'nome'          => $p['nome'] ?? '',
    'email'         => $p['email'] ?? '',
    'area'          => $p['area'] ?? null,
    'especialidade' => $p['especialidade'] ?? null,
    'foto'          => foto_url($p['foto'] ?? null),
];
?>
<script>window.USUARIO=<?= json_encode($u, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
