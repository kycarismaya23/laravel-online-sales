document.addEventListener("DOMContentLoaded", () => {
    const tokenEl = document.querySelector('meta[name="csrf-token"]');
    window.csrfToken = tokenEl ? tokenEl.getAttribute("content") : "";
});
