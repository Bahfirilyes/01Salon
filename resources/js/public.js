import { pushSupported, subscribe } from './push';

const t = (k, v = {}) => Object.entries(v).reduce((s, [a, b]) => s.split(':' + a).join(b), (window.I18N || {})[k] || k);

// Confirmation et envoi unique (double tap sur téléphone)
document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset.confirm && !window.confirm(f.dataset.confirm)) return e.preventDefault();
    if (f.matches('[data-once]')) {
        if (f.dataset.sent) return e.preventDefault();
        f.dataset.sent = '1';
        setTimeout(() => delete f.dataset.sent, 8000);
    }
});

// Ticket : position et attente mises à jour toutes les 20 s ; vibration quand c'est le tour
const ticket = document.querySelector('[data-ticket]');
if (ticket) {
    const show = (state) => {
        const map = { waiting: 'waiting', called: 'called', done: 'done' };
        const key = map[state.status] || 'over';
        ticket.querySelectorAll('[data-state]').forEach((el) => (el.hidden = el.dataset.state !== key));
        ticket.querySelector('[data-ahead]').textContent = state.ahead;
        ticket.querySelector('[data-eta]').textContent = t('min', { n: state.eta });
        ticket.querySelector('[data-staff]').textContent = state.staff || '';
        if (state.status === 'called' && ticket.dataset.status !== 'called' && navigator.vibrate) navigator.vibrate([300, 150, 300]);
        ticket.dataset.status = state.status;
    };
    const poll = async () => {
        if (!['waiting', 'called'].includes(ticket.dataset.status)) return;
        try {
            const res = await fetch(ticket.dataset.ticket, { headers: { Accept: 'application/json' } });
            if (res.ok) show(await res.json());
        } catch { /* hors ligne */ }
    };
    setInterval(() => !document.hidden && poll(), 20000);
    document.addEventListener('visibilitychange', () => !document.hidden && poll());
}

// Notifications du ticket / du rendez-vous
const pushBox = document.querySelector('[data-push]');
const d = document.body.dataset;
if (pushBox) {
    const msg = pushBox.querySelector('[data-push-msg]');
    const btn = pushBox.querySelector('button');
    const say = (k, ok) => { msg.hidden = false; msg.textContent = t(k); msg.className = `mt-2 text-sm font-semibold ${ok ? 'text-emerald-700' : 'text-red-700'}`; };
    if (!d.vapid || !pushSupported()) {
        pushBox.remove();
    } else {
        const scope = pushBox.dataset.push.replace(/\/push$/, '/');
        navigator.serviceWorker.getRegistration(scope).then(async (reg) => {
            if (reg && Notification.permission === 'granted' && (await reg.pushManager.getSubscription())) { btn.hidden = true; say('push_on', true); }
        });
        btn.addEventListener('click', async () => {
            btn.disabled = true;
            const r = await subscribe({ vapid: d.vapid, sw: d.sw, scope, url: pushBox.dataset.push }).catch(() => 'error');
            btn.disabled = false;
            if (r === 'ok') { btn.hidden = true; say('push_on', true); } else say(r === 'denied' ? 'push_denied' : 'push_error', false);
        });
    }
}

// Réservation : créneaux libres selon prestation / coiffeur / jour
const form = document.querySelector('[data-booking]');
if (form) {
    const box = form.querySelector('[data-slots]');
    const info = form.querySelector('[data-slots-msg]');
    const submit = form.querySelector('[data-submit]');
    const time = form.elements.time;
    const val = (n) => form.querySelector(`input[name=${n}]:checked`)?.value ?? '';
    const pick = (b) => {
        box.querySelectorAll('.chip').forEach((c) => c.classList.toggle('on', c === b));
        time.value = b.textContent;
        submit.disabled = false;
    };
    const load = async () => {
        const service = val('service'), date = val('date');
        box.replaceChildren();
        submit.disabled = true;
        if (!service || !date) return;
        info.hidden = false;
        info.textContent = t('loading');
        const q = new URLSearchParams({ service, staff: val('staff'), date });
        const res = await fetch(`${form.dataset.booking}?${q}`, { headers: { Accept: 'application/json' } });
        const { slots = [] } = res.ok ? await res.json() : {};
        info.textContent = t('no_slot');
        info.hidden = slots.length > 0;
        box.replaceChildren(...slots.map((s) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'chip';
            b.textContent = s;
            b.addEventListener('click', () => pick(b));
            if (s === time.value) setTimeout(() => pick(b));
            return b;
        }));
    };
    form.addEventListener('change', (e) => { if (['service', 'staff', 'date'].includes(e.target.name)) load(); });
    load();
}
