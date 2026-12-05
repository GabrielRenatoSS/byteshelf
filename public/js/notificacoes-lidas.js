const formularioLeitura = document.getElementById('notification-read-form');

if (formularioLeitura) {
    fetch(formularioLeitura.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new FormData(formularioLeitura),
    }).then(async resposta => {
        if (!resposta.ok) return;

        const dados = await resposta.json();
        if (!dados.tem_nao_lidas) {
            document.querySelectorAll('[data-unread-dot]').forEach(bolinha => bolinha.remove());
        }
    }).catch(() => {
        // Se a leitura não foi registrada, a próxima visita tenta novamente.
    });
}
