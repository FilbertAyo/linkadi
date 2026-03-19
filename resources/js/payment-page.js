function initPaymentSubmitGuards(root) {
    const forms = root.querySelectorAll('[data-pay-trigger-form]');
    forms.forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-pay-trigger-button]');
            if (!button) return;

            button.disabled = true;
            if (button.dataset.loadingText) {
                button.textContent = button.dataset.loadingText;
            }
        });
    });
}

function initPendingPaymentPolling(root) {
    const pending = root.dataset.zenopayPending === '1';
    if (!pending) return;

    const statusUrl = root.dataset.statusUrl;
    const orderShowUrl = root.dataset.orderShowUrl;
    const pollMessage = document.getElementById('zenopayPollMessage');
    if (!statusUrl || !orderShowUrl || !pollMessage) return;

    const interval = 3000;
    let stopped = false;

    const check = () => {
        if (stopped) return;

        pollMessage.textContent = 'Checking status...';
        fetch(statusUrl, {
            method: 'GET',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.status === 'paid') {
                    stopped = true;
                    pollMessage.textContent = 'Payment received! Redirecting...';
                    window.location.href = `${orderShowUrl}?paid=1`;
                    return;
                }

                if (data.status === 'failed' || data.status === 'cancelled') {
                    stopped = true;
                    pollMessage.textContent = 'Payment was not completed. Reloading...';
                    setTimeout(() => {
                        window.location.reload();
                    }, 1200);
                    return;
                }

                pollMessage.textContent = `Still waiting. Next check in ${interval / 1000}s...`;
                setTimeout(check, interval);
            })
            .catch(() => {
                if (stopped) return;
                pollMessage.textContent = 'Could not check status. Retrying...';
                setTimeout(check, interval);
            });
    };

    setTimeout(check, 2000);
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('paymentPageRoot');
    if (!root) return;

    initPaymentSubmitGuards(root);
    initPendingPaymentPolling(root);
});
