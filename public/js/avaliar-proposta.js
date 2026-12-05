document.querySelectorAll('[data-proposal-dialog]').forEach(button => {
    button.addEventListener('click', () => {
        document.getElementById(button.dataset.proposalDialog).showModal();
    });
});

document.querySelectorAll('[data-close-proposal-dialog]').forEach(button => {
    button.addEventListener('click', () => button.closest('dialog').close());
});
