const periodosRelatorio = document.querySelector('.report-presets');

if (periodosRelatorio) {
    const form = periodosRelatorio.closest('form');
    const { inicio, fim } = form.elements;
    const atalhos = periodosRelatorio.querySelectorAll('button');

    function atualizarAtalhos() {
        atalhos.forEach(botao => {
            const selecionado = inicio.value === botao.dataset.inicio && fim.value === botao.dataset.fim;
            botao.setAttribute('aria-pressed', String(selecionado));
        });
    }

    atalhos.forEach(botao => {
        botao.addEventListener('click', () => {
            inicio.value = botao.dataset.inicio;
            fim.value = botao.dataset.fim;
            atualizarAtalhos();
        });
    });

    inicio.addEventListener('input', atualizarAtalhos);
    fim.addEventListener('input', atualizarAtalhos);
    atualizarAtalhos();
    periodosRelatorio.hidden = false;
}
