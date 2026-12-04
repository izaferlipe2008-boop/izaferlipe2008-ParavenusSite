<?php require __DIR__.'/inc/protege.php'; ?>
<!DOCTYPE html>
    <html lang="pt-BR">
        <head>
            <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
            <title>Sobre o ParaVênus</title>
            <link rel="stylesheet" href="style.css">
        </head>
    <body>
        <main id="main">
            <section class="hero">
                <div class="wrap">
                    <div>
                        <h1>Um lugar para ouvir quem realmente trabalha lá</h1>
                        <p>O ParaVênus reúne notas e relatos de mulheres da tecnologia para que a escolha de uma empresa não dependa só da vitrine de diversidade.</p>
                    </div>
                </div>
            </section>
            <div class="wrap sobre"><nav class="toc" aria-label="Nesta página">
                <a href="#missao">Nossa missão</a>
                <a href="#quem">Quem faz o ParaVênus</a>
                <a href="#moderacao">Moderação e independência</a>
                <a href="#selos">Como damos os selos</a>
                <a href="#verificado">Relato verificado</a>
                <a href="#curriculo">Gerador de currículo</a></nav>
            <article class="leitura">
            <section id="missao">
                <h2>Nossa missão</h2>
                <p>Muita empresa fala de diversidade em campanha e esquece de mostrar o que acontece na reunião de arquitetura, na revisão de salário ou depois de uma denúncia. Queremos que quem procura vaga encontre essa resposta antes de aceitar a proposta.</p>
                <p>Por isso mostramos notas e relatos reais: de um lado, as empresas que abrem espaço para mulheres em cargos técnicos e de liderança; de outro, as que ainda precisam mudar.</p>
            </section>
            <section id="quem">
                <h2>Quem faz o ParaVênus</h2>
                <p>O projeto nasceu como trabalho acadêmico e segue em construção.</p>
                <ul class="pessoas">
                    <li>
                        <span class="av">
                            <span class="foto">CA</span>
                        </span><strong>Cauã</strong>
                        <span>Design e desenvolvimento</span>
                    </li>
                    <li>
                        <span class="av">
                            <span class="foto">BR</span>
                        </span><strong>Breno</strong>
                        <span>Design e documentação</span>
                    </li>
                    <li>
                        <span class="av">
                            <span class="foto">RO</span>
                        </span><strong>Rodrigo</strong>
                        <span>Desenvolvimento</span>
                    </li>
                    <li>
                        <span class="av">
                            <span class="foto">DA</span>
                        </span><strong>Daniel</strong>
                        <span>Documentação</span>
                    </li>
                     <li>
                        <span class="av">
                            <span class="foto">IZ</span>
                        </span><strong>Izadora</strong>
                        <span>Documentação, idealização e desenvolvimento</span>
                    </li>
                </ul>
            </section>
<section id="moderacao"><h2>Moderação e independência</h2><p>Nosso compromisso é com as usuárias. Estas regras valem para todas as empresas, sem exceção:</p><ul><li>Nenhuma empresa pode pagar para remover, ocultar ou alterar avaliações.</li><li>A empresa pode responder publicamente, mas a resposta aparece ao lado do relato, nunca no lugar dele.</li><li>Só retiramos do ar linguagem de ódio, ameaças e exposição de dados pessoais.</li><li>Críticas e relatos de assédio ficam no ar, e as autoras continuam anônimas.</li></ul></section>
<section id="selos"><h2>Como damos os selos</h2><p>O selo vem da nota média dos relatos, somada a práticas que a empresa precisa comprovar.</p><table><caption class="vh">Critérios dos selos</caption><thead><tr><th>Selo</th><th>Nota</th><th>O que significa</th></tr></thead><tbody>
<tr><th>Diamante</th><td>9 ou mais</td><td>Políticas afirmativas ativas, liderança feminina presente e ambiente seguro.</td></tr>
<tr><th>Ouro</th><td>7,5 a 8,9</td><td>Ambiente seguro e plano de carreira claro.</td></tr>
<tr><th>Prata</th><td>5 a 7,4</td><td>Bom dia a dia, mas com lacunas em denúncia ou promoção.</td></tr>
<tr><th>Bronze</th><td>3 a 4,9</td><td>Histórico repetido de estagnação de carreira para mulheres.</td></tr>
<tr><th>Alerta</th><td>abaixo de 3</td><td>Negligência do RH diante de denúncias.</td></tr></tbody></table></section>
<section id="verificado"><h2>Relato verificado</h2><p>Quem quiser dar mais peso ao relato pode confirmar o e-mail corporativo. Guardamos só a confirmação de que existe vínculo com a empresa. Seu nome e seu e-mail não aparecem para ninguém.</p></section>
<section id="curriculo"><h2>Gerador de currículo</h2><p>Você preenche seus dados e baixa um arquivo Word (.docx) limpo, sem tabelas nem colunas, que é o formato que os sistemas de triagem leem melhor. Também dá para salvar em PDF com texto selecionável.</p><p><a class="btn" href="curriculo.php">Criar meu currículo</a></p></section>
</article></div></main>
<?php include __DIR__ . '/inc/usuario_js.php'; ?>
<script src="site.js"></script></body></html>
