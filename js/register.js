// js/register.js
document.getElementById("registerForm").addEventListener("submit", async (e) => {
  e.preventDefault();

  const email    = document.getElementById("email").value.trim();
  const password = document.getElementById("password").value.trim();
  const vorname  = document.getElementById("vorname").value.trim();
  const nachname = (document.getElementById("nachname")?.value ?? "-").trim();

  try {
    const res = await fetch("/api/register.php", {
      method: "POST",
      credentials: "include", // Session-Cookie mitgeben
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: new URLSearchParams({ email, password, vorname, nachname }),
    });

    const text = await res.text();
    let data;
    try { data = JSON.parse(text); } catch { throw new Error(text || "Serverfehler"); }

    if (data.status === "success") {
      // Nach Registrierung: zur Login-Seite
      window.location.href = "login.html";
    } else {
      alert("Registrierung fehlgeschlagen: " + (data.message || "Unbekannter Fehler"));
    }
  } catch (err) {
    console.error(err);
    alert("Registrierung fehlgeschlagen! " + (err.message || ""));
  }
});
