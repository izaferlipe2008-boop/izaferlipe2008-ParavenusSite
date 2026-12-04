/* Dados de demonstração + cabeçalho/rodapé únicos para todas as páginas */
const T={d:['Diamante','D','#1f78b4'],o:['Ouro','O','#a87400'],p:['Prata','P','#6b7285'],b:['Bronze','B','#96532a'],a:['Alerta','!','#b3261e']};
const TAGS={remoto:'100% remoto',maes:'Mães na liderança',mulheres:'+50% mulheres',licenca:'Licença parental igualitária',denuncia:'Canal de denúncia',equidade:'Equidade salarial'};
const D=[
{id:'vt',n:'Vênus Tech',s:'Software B2B',f:340,x:9.8,t:'d',g:['mulheres','maes','licenca','denuncia','equidade','remoto'],c:'Desenvolvedora front-end sênior',r:'Entrei júnior e em dois anos liderava um squad. A cultura de feedback é real e a licença parental vale para todo mundo.',ok:1,v:['Engenheira de software pleno','Analista de dados júnior','Product designer']},
{id:'nc',n:'Nimbus Cloud',s:'Infraestrutura cloud',f:890,x:8.6,t:'o',g:['equidade','denuncia','remoto'],c:'Engenheira DevOps',r:'Salário justo e promoção clara. O ponto fraco é que a diretoria ainda é majoritariamente masculina.',ok:1,v:['SRE pleno','Analista de segurança']},
{id:'bf',n:'ByteForge Labs',s:'Consultoria de TI',f:210,x:6.9,t:'p',g:['denuncia','remoto'],c:'Analista de sistemas',r:'O RH escuta, mas as decisões técnicas importantes acontecem num grupo onde nunca me chamaram.',ok:0,v:['Desenvolvedora Java pleno']},
{id:'ch',n:'CodeHive',s:'Startup fintech',f:95,x:6.1,t:'p',g:['mulheres'],c:'Desenvolvedora back-end',r:'Time bacana no dia a dia, mas não existe processo formal para denúncia.',ok:0,v:['Dev back-end júnior','QA']},
{id:'qd',n:'Quantum Dynamics',s:'Hardware e IoT',f:430,x:4.2,t:'b',g:[],c:'Engenheira de firmware',r:'Clima pesado em reuniões técnicas e interrupções constantes. Fui ignorada em promoções.',ok:1,v:[]},
{id:'nx',n:'NexTech Solutions',s:'Sistemas legados',f:260,x:1.8,t:'a',g:[],c:'Analista de suporte',r:'Denunciei ao RH e o processo não andou. Pedi desligamento três meses depois.',ok:0,v:[]}];
const ini=n=>n.split(' ').map(p=>p[0]).join('').slice(0,2);
/* Para usar foto real: troque o <span class="foto"> por <span class="foto"><img src="logo.png" alt=""></span> */
const av=(e,g)=>`<span class="av${g?' g':''}" style="--c:${T[e.t][2]}"><span class="foto">${ini(e.n)}</span><b class="sel" aria-hidden="true">${T[e.t][1]}</b></span>`;
document.head.insertAdjacentHTML('beforeend','<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap">');
/* ---------- utilitários e ícone/menu do usuário ---------- */
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const U=window.USUARIO||null;
const ICONE='<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="9" r="4.2"/><path d="M3.5 21c.7-4.4 4.2-6.6 8.5-6.6s7.8 2.2 8.5 6.6z"/></svg>';
const perfilHTML=()=>!U||!U.nome?'<a class="btn sec" href="logout.php">Sair</a>':
`<div class="perfil"><button class="perfil-btn" id="perfil-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="perfil-menu" aria-label="Meu perfil: ${esc(U.nome)}" title="Bem-vindo(a), ${esc(U.nome)}">${U.foto?`<img src="${esc(U.foto)}" alt="">`:ICONE}</button>
<div class="perfil-menu" id="perfil-menu" role="region" aria-label="Meu perfil" hidden><p class="bv">Bem-vindo(a), ${esc(U.nome)}</p>
<dl><div><dt>Nome</dt><dd>${esc(U.nome)}</dd></div><div><dt>E-mail</dt><dd>${esc(U.email)}</dd></div><div><dt>Especialidade</dt><dd>${esc(U.especialidade||'Não informada')}</dd></div><div><dt>Área</dt><dd>${esc(U.area||'Não informada')}</dd></div></dl>
<div class="acoes"><a class="btn" href="perfil.php">Ver e editar perfil</a><a class="btn sec" href="logout.php">Sair</a></div></div></div>`;
/* ---------- vagas: usado em vagas.php e empresa.php ---------- */
const relDias=n=>n<=0?'hoje':n==1?'ontem':n<30?`há ${n} dias`:n<60?'há 1 mês':`há ${Math.floor(n/30)} meses`;
const dataBR=iso=>String(iso).split('-').reverse().join('/');
const brl=n=>n==null?'A combinar':Number(n).toLocaleString('pt-BR',{style:'currency',currency:'BRL',maximumFractionDigits:0});
const vagaHTML=(v,comEmpresa)=>`<li class="vaga"><div class="vaga-info"><h3>${esc(v.titulo)}</h3>${comEmpresa?`<p class="vaga-emp"><a href="empresa.php?id=${esc(v.slug)}">${esc(v.empresa)}</a></p>`:''}
<p class="vaga-chips"><span class="chip"><b>Local</b>${esc(v.local)}</span><span class="chip"><b>Modalidade</b>${esc(v.modalidade)}</span>${v.nivel?`<span class="chip"><b>Nível</b>${esc(v.nivel)}</span>`:''}<span class="chip"><b>Área</b>${esc(v.area)}</span><span class="chip"><b>Salário</b>${esc(brl(v.salario))}</span></p>
<p class="vaga-pub">Publicada em <time datetime="${esc(v.publicada)}">${dataBR(v.publicada)}</time> (${relDias(v.dias)})</p><p class="vaga-desc">${esc(v.descricao)}</p></div><a class="btn sec" href="curriculo.php">Enviar currículo</a></li>`;
const NAV=[['index.php','Ranking'],['vagas.php','Vagas'],['curriculo.php','Currículo'],['sobre.php','Sobre']];
const cur=location.pathname.split('/').pop()||'index.php';
document.body.insertAdjacentHTML('afterbegin',`<a class="skip" href="#main">Ir para o conteúdo</a><header class="top"><div class="wrap bar"><a class="logo" href="index.php">Para<b>Vênus</b></a><nav aria-label="Principal">${NAV.map(([h,t])=>`<a href="${h}"${h==cur?' aria-current="page"':''}>${t}</a>`).join('')}</nav><a class="btn" href="avaliar.php">Avaliar empresa</a>${perfilHTML()}</div></header>`);
document.body.insertAdjacentHTML('beforeend',`<footer><div class="wrap fcols"><div><a class="logo" href="index.php">Para<b>Vênus</b></a><p>Plataforma feita por e para mulheres da tecnologia. Empresas e relatos deste modelo são fictícios.</p></div><div><h2>Plataforma</h2><a href="index.php">Ranking de empresas</a><a href="avaliar.php">Avaliar empresa</a><a href="curriculo.php">Criar currículo</a></div><div><h2>Institucional</h2><a href="sobre.php">Sobre o ParaVênus</a><a href="sobre.php#moderacao">Regras de moderação</a><a href="sobre.php#selos">Critérios dos selos</a></div></div></footer><a class="jogo" href="jogo/index.php">Treine no jogo ParaVênus</a>`);

/* menu do perfil: abre/fecha com clique, Esc e clique fora */
(()=>{const b=document.getElementById('perfil-btn'),m=document.getElementById('perfil-menu');if(!b)return;
const fechar=f=>{m.hidden=true;b.setAttribute('aria-expanded','false');if(f)b.focus()};
b.addEventListener('click',()=>{const abrir=m.hidden;m.hidden=!abrir;b.setAttribute('aria-expanded',abrir)});
document.addEventListener('click',e=>{if(!m.hidden&&!e.target.closest('.perfil'))fechar()});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!m.hidden)fechar(true)})})();
