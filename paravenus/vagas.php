<?php
require __DIR__ . '/inc/protege.php';
require_once __DIR__ . '/inc/esquema.php';
require_once __DIR__ . '/inc/perfil.php';
require_once __DIR__ . '/inc/vagas.php';

$erro = '';
$vagas = $empresas = [];
try {
    $db = conectar();
    garantir_esquema($db);
    $vagas    = vagas_abertas($db);
    $empresas = empresas_do_banco($db);
} catch (PDOException $e) {
    error_log('[ParaVênus] ' . $e->getMessage());
    $erro = 'Não foi possível carregar as vagas agora. Tente novamente em instantes.';
}
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Vagas abertas: ParaVênus</title><meta name="description" content="Vagas abertas nas empresas de tecnologia do ParaVênus, com local, modalidade e data de publicação."><link rel="stylesheet" href="style.css"></head>
<body><main id="main">
<section class="hero"><div class="wrap"><div><h1>Vagas abertas nas empresas do ParaVênus</h1><p>Veja onde cada vaga fica, a modalidade e há quanto tempo foi publicada, e confira a nota da empresa antes de se candidatar.</p></div></div></section>
<div class="wrap grade"><aside aria-label="Filtros"><h2>Filtros</h2>
<label for="busca">Buscar vaga</label><input id="busca" type="search" placeholder="Cargo ou empresa" autocomplete="off">
<label for="f-emp">Empresa</label><select id="f-emp"><option value="">Todas</option></select>
<label for="f-mod">Modalidade</label><select id="f-mod"><option value="">Todas</option></select>
<label for="f-area">Área</label><select id="f-area"><option value="">Todas</option></select></aside>
<section aria-labelledby="vg"><h2 id="vg">Vagas por empresa</h2>
<?php if ($erro): ?><p class="ok erro" role="alert"><?= h($erro) ?></p><?php endif; ?>
<p id="n" role="status" class="dica"></p><div id="grupos"></div></section></div></main>
<script>window.VAGAS=<?= json_js($vagas) ?>;window.EMPRESAS=<?= json_js($empresas) ?>;</script>
<?php include __DIR__ . '/inc/usuario_js.php'; ?>
<script src="site.js"></script>
<script>
const $=i=>document.getElementById(i);
const uniq=a=>[...new Set(a)].sort((x,y)=>x.localeCompare(y,'pt-BR'));
const avPorNome=n=>{const e=D.find(x=>x.n==n);return e?av(e):''};
const preencher=(sel,vals)=>$(sel).insertAdjacentHTML('beforeend',vals.map(v=>`<option>${esc(v)}</option>`).join(''));
preencher('f-emp',uniq(EMPRESAS.map(e=>e.nome)));preencher('f-mod',uniq(VAGAS.map(v=>v.modalidade)));preencher('f-area',uniq(VAGAS.map(v=>v.area)));
function r(){
  const k=$('busca').value.trim().toLowerCase(),fe=$('f-emp').value,fm=$('f-mod').value,fa=$('f-area').value;
  const ok=v=>(!k||(v.titulo+' '+v.empresa).toLowerCase().includes(k))&&(!fm||v.modalidade==fm)&&(!fa||v.area==fa);
  const filtrando=!!(k||fm||fa);let total=0,comVaga=0;
  const html=EMPRESAS.filter(e=>!fe||e.nome==fe).map(e=>{
    const vs=VAGAS.filter(v=>v.id_empresa==e.id_empresa&&ok(v));
    if(filtrando&&!vs.length)return'';            // com filtro, esconde empresa sem resultado
    total+=vs.length;if(vs.length)comVaga++;
    return`<article class="painel"><div class="grupo-emp">${avPorNome(e.nome)}<div><h2><a href="empresa.php?id=${esc(e.slug)}">${esc(e.nome)}</a></h2><p>${esc(e.setor)}, ${esc(e.local)}</p></div></div>`+
      (vs.length?`<ul class="vagas">${vs.map(v=>vagaHTML(v,false)).join('')}</ul>`:'<p>Nenhuma vaga aberta no momento.</p>')+'</article>'}).join('');
  $('n').textContent=total+(total==1?' vaga aberta':' vagas abertas')+' em '+comVaga+(comVaga==1?' empresa':' empresas');
  $('grupos').innerHTML=html||'<p class="vazio">Nenhuma vaga com esses filtros. Remova um filtro para ampliar a busca.</p>'}
document.querySelector('.grade').addEventListener('input',r);r();
</script></body></html>
