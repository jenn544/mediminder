// js/login.js
document.getElementById("loginForm").addEventListener("submit", async (e) => {
  e.preventDefault();

  const email    = document.getElementById("email").value.trim();
  const password = document.getElementById("password").value.trim();

  try {
    const res = await fetch("/api/login.php", {
      method: "POST",
      credentials: "include", // Session-Cookie mitgeben
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: new URLSearchParams({ email, password }),
    });

    const text = await res.text();
    let data;
    try { data = JSON.parse(text); } catch { throw new Error(text || "Serverfehler"); }

    if (data.status === "success") {
      // Erfolgreich eingeloggt -> Dashboard
      window.location.href = "dashboard.php";
    } else {
      alert(data.message || "Login fehlgeschlagen.");
    }
  } catch (error) {
    console.error("Error:", error);
    alert("Etwas ist schiefgelaufen! " + (error.message || ""));
  }
});
