import { pushSupported, subscribe } from './push';

// Confirmation avant une action : <form data-confirm="Texte">
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// Aperçu d'une image choisie : <input type="file" data-preview="#id-img">
document.addEventListener('change', (e) => {
    const input = e.target;
    if (!input.matches('input[type=file][data-preview]') || !input.files[0]) return;
    const img = document.querySelector(input.dataset.preview);
    if (img) { img.src = URL.createObjectURL(input.files[0]); img.hidden = false; }
});

// Menu latéral sur mobile
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-toggle-nav]')) document.getElementById('side').classList.toggle('max-lg:hidden');
});

// Copier un lien : <button data-copy="texte">
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-copy]');
    if (!btn) return;
    await navigator.clipboard.writeText(btn.dataset.copy);
    const old = btn.textContent;
    btn.textContent = (window.I18N || {}).copied || 'OK';
    setTimeout(() => (btn.textContent = old), 1500);
});

// File d'attente : mise à jour toutes les 15 s (nouveaux tickets en ligne), sauf pendant une saisie
const queue = document.querySelector('[data-refresh]');
if (queue) {
    setInterval(async () => {
        if (document.hidden || queue.contains(document.activeElement) && document.activeElement.matches('input, select')) return;
        try {
            const res = await fetch(queue.dataset.refresh, { headers: { Accept: 'text/html' } });
            if (res.ok && !res.redirected) queue.innerHTML = await res.text();
        } catch { /* hors ligne : on réessaie au prochain tour */ }
    }, 15000);
}

// Rendez-vous pris par le salon : heures libres selon prestation / coiffeur / jour
const salonForm = document.querySelector('[data-salon-slots]');
if (salonForm) {
    const time = salonForm.elements.time;
    const load = async () => {
        const q = new URLSearchParams({ service: salonForm.elements.service.value, staff: salonForm.elements.staff.value, date: salonForm.elements.date.value });
        time.replaceChildren(new Option('…', ''));
        const res = await fetch(`${salonForm.dataset.salonSlots}?${q}`, { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const { slots } = await res.json();
        time.replaceChildren(...(slots.length ? slots.map((s) => new Option(s, s)) : [new Option('—', '')]));
    };
    ['service', 'staff', 'date'].forEach((n) => salonForm.elements[n].addEventListener('change', load));
    load();
}

// Alertes sur le téléphone du salon
const box = document.querySelector('[data-merchant-push]');
const body = document.body.dataset;
if (box && body.vapid && pushSupported() && Notification.permission !== 'denied') {
    navigator.serviceWorker.getRegistration(body.scope).then(async (reg) => {
        const sub = reg && (await reg.pushManager.getSubscription());
        if (sub && Notification.permission === 'granted') return;
        box.classList.replace('hidden', 'flex');
        box.querySelector('button').addEventListener('click', async () => {
            const r = await subscribe({ vapid: body.vapid, sw: body.sw, scope: body.scope, url: body.pushUrl }).catch(() => 'error');
            if (r === 'ok') box.remove();
        });
    });
}
