// js/logout.js
(() => {
  const btn = document.getElementById('logoutBtn');
  if (!btn) return; // Seite ohne Logout-Button

  btn.addEventListener('click', async (e) => {
    e.preventDefault();

    try {
      const res = await fetch('/api/logout.php', {
        method: 'POST',                 // POST vermeidet Caching / Proxies
        credentials: 'include',
        headers: { 'Accept': 'application/json' },
        cache: 'no-store',
      });

      // 204 oder 200 -> beides ok; wir versuchen JSON, sonst Fallback
      let json = null;
      const text = await res.text();
      try { json = text ? JSON.parse(text) : null; } catch {}

      if (res.ok && (!json || json.status === 'success')) {
        // (Optional) Client-Storage leeren
        try { localStorage.clear(); sessionStorage.clear(); } catch {}
        window.location.href = 'login.html';
      } else {
        alert('Logout fehlgeschlagen.');
        console.error('Logout response:', res.status, text);
      }
    } catch (err) {
      console.error('Logout error:', err);
      alert('Logout fehlgeschlagen.');
    }
  });
})();
