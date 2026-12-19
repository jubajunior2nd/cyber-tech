document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const confirmation = form.dataset.confirm;

    if (confirmation && ! window.confirm(confirmation)) {
        event.preventDefault();
    }
});