/* ParaVênus: login.js, só interface (trocar de aba e mostrar/ocultar senha).
   O envio do formulário e a conferência no banco são feitos pelo PHP (login.php). */
(() => {
  const abas = {
    entrar: { aba: document.getElementById('aba-entrar'), painel: document.getElementById('painel-entrar') },
    criar:  { aba: document.getElementById('aba-criar'),  painel: document.getElementById('painel-criar')  },
  };

  function mostrar(qual, focar) {
    for (const [k, { aba, painel }] of Object.entries(abas)) {
      const ativa = k === qual;
      aba.setAttribute('aria-selected', ativa);
      aba.tabIndex = ativa ? 0 : -1;
      painel.hidden = !ativa;
    }
    if (focar) abas[qual].painel.querySelector('input:not([type=hidden])').focus();
  }
  abas.entrar.aba.onclick = () => mostrar('entrar', true);
  abas.criar.aba.onclick  = () => mostrar('criar', true);

  document.querySelector('.abas-login').addEventListener('keydown', e => {
    if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
    const qual = abas.entrar.aba.getAttribute('aria-selected') === 'true' ? 'criar' : 'entrar';
    mostrar(qual); abas[qual].aba.focus();
  });

  document.querySelectorAll('.ver-senha').forEach(b => b.onclick = () => {
    const campo = document.getElementById(b.getAttribute('aria-controls'));
    const mostrando = campo.type === 'text';
    campo.type = mostrando ? 'password' : 'text';
    b.textContent = mostrando ? 'Mostrar' : 'Ocultar';
    b.setAttribute('aria-pressed', !mostrando);
  });
})();
