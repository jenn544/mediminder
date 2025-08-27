// /js/profile.js

async function loadProfile() {
  const response = await fetch('/api/profile.php', {
    credentials: 'include'            // <— hinzufügen
  });
  const result = await response.json();
  if (result.status === 'success') {
    const data = result.data || {};
    document.getElementById('name').value = data.name || '';
    document.getElementById('email').value = data.email || '';
    document.getElementById('birthdate').value = data.birthdate || '';
  } else {
    alert('Fehler beim Laden der Profildaten');
  }
}

async function saveProfile() {
  const payload = {
    name: document.getElementById('name').value,
    email: document.getElementById('email').value,
    password: document.getElementById('password').value,
    birthdate: document.getElementById('birthdate').value
  };

  const response = await fetch('/api/profile.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    credentials: 'include',           // <— hinzufügen
    body: JSON.stringify(payload)
  });

  const result = await response.json();
  if (result.status === 'success') {
    alert('Profil gespeichert!');
    document.getElementById('password').value = '';
  } else {
    alert(result.message || 'Fehler beim Speichern');
  }
}

document.getElementById('saveBtn').addEventListener('click', saveProfile);
loadProfile();
