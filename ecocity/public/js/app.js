// Только удобства: без JavaScript все формы работают так же.
document.addEventListener('submit', (event) => {
    const button = event.submitter;
    const question = button?.dataset.confirm ?? event.target.dataset.confirm;

    if (question && !window.confirm(question)) {
        event.preventDefault();
    }
});
