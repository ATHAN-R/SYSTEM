<?php
session_start();
if (!isset($_SESSION['username'])) {
  header("Location: index.html");
  exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>AUG DEPT. — Inventory</title>
  <link rel="icon" href="https://placehold.co/32x32/FFFFFF/000000?text=AD">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
  <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Alfa+Slab+One&display=swap" rel="stylesheet">
  <style> body{font-family:'Inter',sans-serif} .font-alfa{font-family:'Alfa Slab One',cursive} .lowrow{background:#fff7ed} </style>
</head>
<body class="bg-gray-100 text-gray-800">
  <script> const notyf = new Notyf({duration:2500, position:{x:'right',y:'top'}}); </script>

  <div class="flex h-full min-h-screen">
   <aside class="w-64 bg-gray-800 text-white flex flex-col border-r border-gray-700 flex-shrink-0">
  <div class="h-20 flex items-center justify-center border-b border-gray-700">
    <h1 class="font-alfa text-4xl tracking-wider text-white">AUG DEPT.</h1>
  </div>
  <nav class="flex-1 px-4 py-6 space-y-2">
    <a href="Dashboard.html" class="flex items-center py-2.5 px-4 rounded-lg hover:bg-gray-700">Dashboard</a>
    <a href="Sales.html" class="flex items-center py-2.5 px-4 rounded-lg hover:bg-gray-700">Sales</a>
    <a href="Inventory.html" class="flex items-center py-2.5 px-4 rounded-lg hover:bg-gray-700">Inventory</a>
    <a href="UserManagement.html" class="admin-only flex items-center py-2.5 px-4 rounded-lg hover:bg-gray-700">User Management</a>
    <a href="Settings.html" class="admin-only flex items-center py-2.5 px-4 rounded-lg hover:bg-gray-700">Settings</a>
  </nav>
  <div class="px-4 py-6 border-t border-gray-700">
    <a href="index.html" class="flex items-center py-2.5 px-4 rounded-lg hover:bg-gray-700">Logout</a>
  </div>
</aside>
<script>
(async function initSession() {
  try {
    const res = await fetch('api/session.php', { credentials: 'include' });
    const s = await res.json();

    if (!s.loggedIn) {
      window.location.href = 'index.html';
      return;
    }

    // Add welcome message
    const welcome = document.createElement('div');
    welcome.className = 'text-xs text-gray-300 text-center py-2 border-t border-gray-700';
    welcome.textContent = `Welcome, ${s.role === 'admin' ? 'Admin' : 'Staff'} (${s.username})`;
    document.querySelector('aside').appendChild(welcome);

    // Hide admin-only items for staff
    if (s.role !== 'admin') {
      document.querySelectorAll('.admin-only').forEach(el => el.remove());
    }
  } catch (err) {
    console.error('Session check failed', err);
    window.location.href = 'index.html';
  }
})();
</script>

    <main class="flex-1 p-8 overflow-x-auto">
      <!-- Breadcrumb + search -->
      <div class="flex items-center justify-between mb-4">
        <div>
          <p class="text-sm text-gray-500">Dashboard / <span class="text-gray-800 font-medium">Inventory</span></p>
          <h2 class="text-3xl font-bold text-gray-800 mt-2">Inventory</h2>
        </div>
        <div class="flex items-center gap-3">
            
          <p class="text-xs text-gray-400">Last updated: <span id="invUpdated">—</span></p>
        </div>
      </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="card">
        <h3 class="font-semibold">Low Stock Threshold</h3>
        <p id="lowTh">—</p>
      </div>
      <div class="card">
        <h3 class="font-semibold">Critical Stock Threshold</h3>
        <p id="critTh">—</p>
      </div>
      <div class="card">
        <h3 class="font-semibold">Recent Changes</h3>
        <div id="recentChanges" class="text-sm space-y-2"></div>
      </div>
    </div>

    <div class="mt-6 card">
      <h3 class="font-semibold">Summary</h3>
      <p id="userCount">— users</p>
    </div>
  </main>
</div>

<script>
async function apiGet(path){ const r=await fetch(path,{credentials:'same-origin'}); return r.json(); }
document.addEventListener('DOMContentLoaded', async ()=>{
  const r = await apiGet('api/dashboard.php');
  if (r.success){
    const s = r.settings || {};
    document.getElementById('lowTh').textContent = s.lowThreshold || '—';
    document.getElementById('critTh').textContent = s.criticalThreshold || '—';
    const container = document.getElementById('recentChanges');
    container.innerHTML='';
    if (r.logs && r.logs.length) r.logs.forEach(l=>{ const d=new Date(l.created_at); const el = document.createElement('div'); el.textContent = `${d.toLocaleString()} — ${l.action} — ${l.details} — by ${l.user}`; container.appendChild(el); });
    else container.textContent='No recent changes.';
    document.getElementById('userCount').textContent = (r.user_count || 0) + ' users';
    if (s.theme === 'dark') document.body.classList.add('dark-mode');
  } else { notyf.error('Failed to load dashboard'); }
});
</script>
</body>
</html>
