// js/medikamente.js
document.addEventListener('DOMContentLoaded', () => {
  const API = '/api/medikamentenprofil.php';

  // form elements
  const form       = document.getElementById('medForm');
  const nameInput  = document.getElementById('name');
  const doseInput  = document.getElementById('dosage');
  const freqSelect = document.getElementById('frequency');

  const weekdayRow = document.getElementById('weekdayRow');
  const weekdaySel = document.getElementById('weekday');

  const timeRow    = document.getElementById('timeRow');
  const timeInput  = document.getElementById('time');

  const list       = document.getElementById('medList');

  function applyFrequencyUI() {
    const mode = freqSelect.value;
    const isWeekly = mode === 'wöchentlich';

    // weekly -> show weekday, hide time
    weekdayRow.hidden = !isWeekly;
    weekdaySel.toggleAttribute('required', isWeekly);

    timeRow.hidden = isWeekly;
    timeInput.toggleAttribute('required', !isWeekly);
    if (isWeekly) timeInput.value = '';
  }

  freqSelect.addEventListener('change', applyFrequencyUI);
  applyFrequencyUI();

  // load bottom list
  async function loadMeds() {
    try {
      const res  = await fetch(API, { credentials: 'include' });
      if (res.status === 401) return redirectToLogin();
      const json = await res.json();
      if (json.status !== 'success') throw new Error(json.message || 'Fehler beim Laden');

      list.innerHTML = '';
      const items = json.data || [];
      if (!items.length) {
        list.innerHTML = `<p class="muted">Noch keine Einträge.</p>`;
        return;
      }

      const weekdayName = ['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'];

      items.forEach(med => {
        const isWeekly = med.frequency === 'wöchentlich';
        const timeTxt  = med.time ? String(med.time).slice(0,5) : '--:--';
        const metaTxt  = isWeekly
          ? `${escapeHTML(med.dosage)} – wöchentlich – ${weekdayName[Number(med.weekday) || 0]}`
          : `${escapeHTML(med.dosage)} – ${escapeHTML(med.frequency)} – ${timeTxt}`;

        const item = document.createElement('div');
        item.className = 'med-list-item';
        item.innerHTML = `
          <div class="title">${escapeHTML(med.name)}</div>
          <div class="line">
            <div class="meta">${metaTxt}</div>
            <button class="delete" data-id="${med.id}" title="Löschen" aria-label="Löschen">
              <i class="fa-solid fa-trash"></i>
            </button>
          </div>
        `;
        list.appendChild(item);

        item.querySelector('.delete').addEventListener('click', async () => {
          if (!confirm('Dieses Medikament wirklich löschen?')) return;
          const del = await fetch(`${API}?id=${encodeURIComponent(med.id)}`, {
            method: 'DELETE',
            credentials: 'include'
          });
          if (del.status === 401) return redirectToLogin();
          loadMeds();
        });
      });
    } catch (e) {
      console.error(e);
      list.innerHTML = `<p class="muted">Laden fehlgeschlagen.</p>`;
    }
  }

  // submit new medication
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const mode = freqSelect.value;
    const isWeekly = mode === 'wöchentlich';

    const payload = {
      name:      nameInput.value.trim(),
      dosage:    doseInput.value.trim(),
      frequency: mode,
      time:      isWeekly ? '' : (timeInput.value || '').trim(),
      weekday:   isWeekly ? parseInt(weekdaySel.value, 10) : null
    };

    try {
      const res = await fetch(API, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      if (res.status === 401) return redirectToLogin();
      const json = await res.json();

      if (json.status === 'success') {
        form.reset();
        // default to "täglich" after reset (so Uhrzeit appears again)
        freqSelect.value = 'täglich';
        applyFrequencyUI();
        loadMeds();
      } else {
        alert(json.message || 'Speichern fehlgeschlagen');
      }
    } catch (err) {
      console.error(err);
      alert('Speichern fehlgeschlagen.');
    }
  });

  function redirectToLogin() {
    alert('Nicht eingeloggt. Bitte erneut anmelden.');
    window.location.href = 'login.html';
  }

  function escapeHTML(str = '') {
    return String(str).replace(/[&<>"']/g, s => ({
      '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
    }[s]));
  }

  // initial
  loadMeds();
});
