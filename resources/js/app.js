const pendingSmsButtons = () => [...document.querySelectorAll('[data-sms-stop-id].is-pending')];

const smsTemplate = document.querySelector('#sms-arrival-template');
if (smsTemplate) {
    const field = smsTemplate.closest('.sms-template-field');
    const highlight = field.querySelector('.sms-template-highlight');
    const syncScroll = () => {
        highlight.scrollTop = smsTemplate.scrollTop;
        highlight.scrollLeft = smsTemplate.scrollLeft;
    };
    const syncSize = () => {
        highlight.style.width = `${smsTemplate.clientWidth + 2}px`;
        highlight.style.height = `${smsTemplate.clientHeight + 2}px`;
        syncScroll();
    };
    const render = () => {
        highlight.replaceChildren(...smsTemplate.value.split(/(\{minutes\}|\{time\})/).map((part, index) => {
            if (index % 2 === 0) return document.createTextNode(part);
            const token = document.createElement('span');
            token.textContent = part;
            return token;
        }), '\n');
        syncSize();
    };

    smsTemplate.addEventListener('input', render);
    smsTemplate.addEventListener('scroll', syncScroll);
    new ResizeObserver(syncSize).observe(smsTemplate);
    render();
    field.classList.add('is-highlighted');
}

const smsArrivalDialog = document.querySelector('#sms-arrival-dialog');
let selectedSmsForm;

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.matches('[data-sms-notify]')) return;

    if (!smsArrivalDialog) {
        if (!window.confirm('Να σταλεί SMS για αυτή τη στάση;')) event.preventDefault();
        return;
    }

    event.preventDefault();
    if (smsArrivalDialog.open) return;

    selectedSmsForm = form;
    smsArrivalDialog.returnValue = '';
    smsArrivalDialog.showModal();
});

smsArrivalDialog?.addEventListener('close', () => {
    const form = selectedSmsForm;
    const minutes = smsArrivalDialog.returnValue;
    selectedSmsForm = null;
    if (!form || !['15', '30', '45'].includes(minutes)) return;

    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'arrival_minutes';
    input.value = minutes;
    form.append(input);
    form.submit();
    input.remove();
});

const feedbackToast = document.querySelector('[data-feedback-toast]');
if (feedbackToast) {
    window.setTimeout(() => feedbackToast.classList.add('is-hiding'), 4000);
    window.setTimeout(() => feedbackToast.remove(), 4300);
}

async function refreshSmsStatuses() {
    const buttons = pendingSmsButtons();
    if (!buttons.length) return;

    try {
        const url = new URL(window.location.href);
        url.searchParams.set('sms_status', '1');
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            redirect: 'manual',
            cache: 'no-store',
        });

        if (response.type === 'opaqueredirect' || [401, 403, 404].includes(response.status)) return;
        if (!response.ok) throw new Error('SMS status unavailable');

        const statuses = await response.json();
        for (const button of buttons) {
            const status = statuses[button.dataset.smsStopId];
            if (['queued', 'sending', 'retrying'].includes(status)) continue;

            const sent = ['accepted', 'delivered'].includes(status);
            button.classList.remove('is-pending');
            button.classList.toggle('is-sent', sent);
            button.textContent = sent ? 'Στάλθηκε' : 'Ειδοποίηση SMS';
        }
    } catch {
        // Keep the pending state on temporary connection errors.
    }

    if (pendingSmsButtons().length) window.setTimeout(refreshSmsStatuses, 3000);
}

if (pendingSmsButtons().length) window.setTimeout(refreshSmsStatuses, 3000);
