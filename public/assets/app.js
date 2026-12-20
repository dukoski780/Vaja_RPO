// RPO – MGJ: interakcije na straneh
document.documentElement.classList.add('js');
const t = (s) => window.PREVODI?.[s] ?? s;

// Filtri in razvrščanje se uveljavijo takoj ob spremembi.
const filtri = document.getElementById('filtri');
if (filtri) {
    filtri.addEventListener('change', (e) => {
        if (e.target.type !== 'number') filtri.submit();
    });
    filtri.querySelectorAll('input[type=number]').forEach((el) =>
        el.addEventListener('keydown', (e) => { if (e.key === 'Enter') filtri.submit(); }));
    filtri.querySelectorAll('input[type=number]').forEach((el) =>
        el.addEventListener('change', () => filtri.submit()));
}
document.querySelectorAll('[data-samodejno]').forEach((el) =>
    el.addEventListener('change', () => el.form.submit()));

// Stran izdelka: izbira barve in velikosti.
const izbira = document.getElementById('izbira');
if (izbira) {
    const razlicice = JSON.parse(izbira.dataset.razlicice);
    const slika = document.getElementById('glavna-slika');
    const imeBarve = document.getElementById('ime-barve');
    const imeVelikosti = document.getElementById('ime-velikosti');
    const sporocilo = document.getElementById('zaloga-sporocilo');
    const razlicicaId = document.getElementById('razlicica_id');
    const kolicina = document.getElementById('kolicina');

    const barva = () => izbira.querySelector('input[name=barva]:checked');
    const velikost = () => izbira.querySelector('input[name=velikost]:checked');

    function osvezi() {
        const b = barva().value;
        imeBarve.textContent = barva().dataset.ime;
        izbira.querySelectorAll('input[name=velikost]').forEach((v) => {
            const z = razlicice[b]?.[v.value]?.zaloga ?? 0;
            v.disabled = z === 0;
            v.closest('.cip').classList.toggle('razprodano', z === 0);
            if (z === 0 && v.checked) v.checked = false;
        });
        const v = velikost();
        imeVelikosti.textContent = v ? v.value : t('izberite');
        const r = v ? razlicice[b][v.value] : null;
        razlicicaId.value = r ? r.id : '';
        sporocilo.textContent = r && r.zaloga <= 5 ? `${t('Samo še')} ${r.zaloga} ${t(r.zaloga === 1 ? 'kos' : (r.zaloga === 2 ? 'kosa' : 'kosi'))} ${t('na zalogi.')}` : '';
        if (r) kolicina.max = Math.min(10, r.zaloga);
    }

    izbira.addEventListener('change', (e) => {
        if (e.target.name === 'barva') {
            slika.src = `/slika.php?id=${izbira.dataset.izdelek}&b=${e.target.dataset.hex}`;
        }
        osvezi();
    });
    izbira.querySelectorAll('[data-kolicina]').forEach((g) => g.addEventListener('click', () => {
        const n = Number(kolicina.value) + Number(g.dataset.kolicina);
        kolicina.value = Math.max(1, Math.min(Number(kolicina.max) || 10, n));
    }));
    izbira.addEventListener('submit', (e) => {
        if (!razlicicaId.value) {
            e.preventDefault();
            sporocilo.textContent = t('Najprej izberite velikost.');
            sporocilo.style.color = 'var(--rdeca)';
        }
    });
    osvezi();
}
