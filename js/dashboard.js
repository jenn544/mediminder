// js/dashboard.js
document.addEventListener('DOMContentLoaded', () => {
  initCalendar();
  initViewSelector();
  loadUsername();
  loadCards();           // uses selectedDateISO
});

let calendar;
let selectedDateISO = formatLocalISO(new Date()); // default = today (local)

// ---------- helpers ----------
function pad(n){ return String(n).padStart(2,'0'); }
function formatLocalISO(d){
  return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;
}
function updateSelectedCell(){
  // highlight the clicked day in the month view
  document.querySelectorAll('.fc-daygrid-day').forEach(c=>c.classList.remove('mm-selected'));
  const cell = document.querySelector(`.fc-daygrid-day[data-date="${selectedDateISO}"]`);
  if (cell) cell.classList.add('mm-selected');
}

// ---------- calendar ----------
function initCalendar() {
  const el = document.getElementById('calendar');
  calendar = new FullCalendar.Calendar(el, {
    initialView: 'dayGridMonth',
    locale: 'de',
    height: 500,
    headerToolbar: false,
    events: fetchEvents,
    dateClick: (info) => {
      selectedDateISO = info.dateStr;   // choose day
      updateSelectedCell();
      loadCards();                      // reflect check-state for this day
      calendar.refetchEvents();         // recolor dots for this day
    },
    eventDidMount: (info) => {
      // color the left dot (month & list views) green if DONE on that event's date
      const dot = info.el.querySelector('.fc-daygrid-event-dot, .fc-list-event-dot');
      if (!dot) return;
      const green = '#26a269';
      const blue  = '#3b3f9b';
      const isDone = !!info.event.extendedProps?.doneOnDate;
      dot.style.backgroundColor = isDone ? green : blue;
      dot.style.borderColor     = isDone ? green : blue;
    }
  });
  calendar.render();
  updateSelectedCell(); // highlight today's cell on first render
}

function initViewSelector() {
  const sel = document.getElementById('viewSelect');
  sel.addEventListener('change', () => {
    calendar.changeView(sel.value);
    // keep the selected date highlight when coming back to month view
    setTimeout(updateSelectedCell, 0);
  });
}

async function fetchEvents(fetchInfo, success, failure) {
  try {
    const res  = await fetch('/api/medikamentenprofil.php', { credentials: 'include' });
    const json = await res.json();
    if (json.status !== 'success') return success([]);

    const meds = json.data || [];
    const events = [];
    const start = new Date(fetchInfo.start);
    const end   = new Date(fetchInfo.end);

    function addEventFor(d, m){
      const dateISO = formatLocalISO(d);

      // derive start time
      let hh = 0, mm = 0;
      if (m.time) {
        const t = String(m.time).slice(0,5).split(':').map(Number);
        hh = t[0] || 0; mm = t[1] || 0;
      }
      // build local date/time (no allDay pills for weekly anymore)
      const when = new Date(d.getFullYear(), d.getMonth(), d.getDate(), hh, mm, 0, 0);

      // mark as done only if THIS event's date is in logs
      const doneOnDate = Array.isArray(m.logs) && m.logs.includes(dateISO);

      events.push({
        id: `${m.id}-${dateISO}`,
        title: `${m.name} (${m.dosage})`,
        start: when,
        allDay: false,
        extendedProps: { doneOnDate }
      });
    }

    meds.forEach(m => {
      for (let d = new Date(start); d < end; d.setDate(d.getDate() + 1)) {
        const dow = d.getDay();
        if (m.frequency === 'täglich') addEventFor(d, m);
        else if (m.frequency === 'wöchentlich' && Number(m.weekday) === dow) addEventFor(d, m);
        else if (m.frequency === 'monatlich' && d.getDate() === new Date().getDate()) addEventFor(d, m);
      }
    });

    success(events);
  } catch (e) {
    console.error(e);
    failure(e);
  }
}

// ---------- greeting ----------
async function loadUsername() {
  try {
    const res  = await fetch('/api/profile.php', { credentials:'include' });
    const json = await res.json();
    if (json.status === 'success') {
      const d = json.data || {};
      const first = d.firstname || (d.name ? String(d.name).split(' ')[0] : '') || '';
      document.getElementById('username').textContent = first;
    }
  } catch {}
}

// ---------- medication cards (bottom list) ----------
async function loadCards() {
  const box = document.getElementById('medCards');
  box.innerHTML = '';

  const weekdayFull = ['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'];

  try {
    const res  = await fetch('/api/medikamentenprofil.php', { credentials:'include' });
    const json = await res.json();
    if (json.status !== 'success') return;

    const meds = json.data || [];

    meds.forEach(med => {
      const isWeekly = med.frequency === 'wöchentlich';
      const timeTxt  = med.time ? String(med.time).slice(0,5) : '';
      const meta = isWeekly
        ? `${escapeHTML(med.dosage)} – wöchentlich – ${weekdayFull[Number(med.weekday) || 0]}`
        : `${escapeHTML(med.dosage)} – ${escapeHTML(med.frequency)} – ${timeTxt}`;

      const checked = Array.isArray(med.logs) && med.logs.includes(selectedDateISO);

      const card = document.createElement('div');
      card.className = 'med-card';
      card.innerHTML = `
        <div class="info">
          <strong>${escapeHTML(med.name)}</strong><br>
          ${meta}
        </div>
        <input type="checkbox" data-id="${med.id}" class="done-chk" aria-label="Als genommen markieren" ${checked ? 'checked' : ''}>
      `;
      box.appendChild(card);
    });

    // patch/undo for the SELECTED day (not always today)
    box.querySelectorAll('.done-chk').forEach(chk => {
      chk.addEventListener('change', async () => {
        const id = chk.dataset.id;
        const action = chk.checked ? 'done' : 'undo';
        try {
          await fetch('/api/medikamentenprofil.php', {
            method: 'PATCH',
            credentials: 'include',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ action, id, date: selectedDateISO })
          });
          calendar.refetchEvents();
        } catch (e) {
          console.error(e);
        }
      });
    });
  } catch (e) {
    console.error(e);
  }
}

function escapeHTML(str='') {
  return String(str).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}
