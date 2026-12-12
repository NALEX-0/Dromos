const feedbackToast = document.querySelector('[data-feedback-toast]');
if (feedbackToast) {
    window.setTimeout(() => feedbackToast.classList.add('is-hiding'), 4000);
    window.setTimeout(() => feedbackToast.remove(), 4300);
}
