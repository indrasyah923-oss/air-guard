<?php
// File monitoring dengan log modal - Format PHP
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Monitoring Ruangan Realtime</title>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body {
  font-family: Arial, sans-serif;
  background: #0a0f1f;
  margin: 0;
  padding: 20px;
  color: white;
}

h1, h2 { text-align: center; color: cyan; }

.container {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 20px;
  margin-top: 20px;
}

.card {
  background: rgba(255,255,255,0.1);
  padding: 20px;
  border-radius: 10px;
}

.value {
  font-size: 32px;
  font-weight: bold;
  text-align: center;
}

.status {
  text-align: center;
  padding: 10px;
  border-radius: 8px;
  font-weight: bold;
  margin-top: 10px;
}

.aman { background: #2ecc71; color: black; }
.bahaya { background: #e74c3c; color: white; }

.update-time {
  text-align: center;
  color: #95a5a6;
  margin-top: 20px;
  font-size: 14px;
}

/* ── KONEKSI INDICATOR (fitur baru, tidak ubah layout) ── */
.conn-bar {
  text-align: center;
  margin-top: 10px;
  font-size: 13px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}
.conn-dot {
  width: 8px; height: 8px; border-radius: 50%;
  background: #95a5a6;
  display: inline-block;
  transition: background 0.3s, box-shadow 0.3s;
}
.conn-dot.online  { background: #2ecc71; box-shadow: 0 0 6px #2ecc71; }
.conn-dot.offline { background: #e74c3c; box-shadow: 0 0 6px #e74c3c; animation: blink 1s step-start infinite; }
@keyframes blink { 50% { opacity: 0; } }
.conn-label { color: #95a5a6; }

/* Button Styles */
.btn {
  padding: 10px 20px;
  border: none;
  border-radius: 5px;
  cursor: pointer;
  font-weight: bold;
  margin: 5px;
  transition: all 0.3s;
}

.btn-primary {
  background: #3498db;
  color: white;
}

.btn-primary:hover {
  background: #2980b9;
}

.btn-danger {
  background: #e74c3c;
  color: white;
  font-size: 12px;
  padding: 5px 10px;
}

.btn-danger:hover {
  background: #c0392b;
}

.btn-warning {
  background: #f39c12;
  color: white;
}

.btn-warning:hover {
  background: #e67e22;
}

.view-log-btn {
  text-align: center;
  margin-top: 20px;
}

/* Modal Styles */
.modal {
  display: none;
  position: fixed;
  z-index: 1000;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0,0,0,0.7);
}

.modal-content {
  background-color: #1a2332;
  margin: 5% auto;
  padding: 0;
  border: 2px solid cyan;
  border-radius: 10px;
  width: 80%;
  max-width: 600px;
  max-height: 80vh;
  display: flex;
  flex-direction: column;
}

.modal-header {
  padding: 20px;
  background: rgba(0, 255, 255, 0.1);
  border-bottom: 2px solid cyan;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.modal-header h2 {
  margin: 0;
  color: cyan;
}

.close {
  color: #aaa;
  font-size: 28px;
  font-weight: bold;
  cursor: pointer;
  background: none;
  border: none;
}

.close:hover,
.close:focus {
  color: #e74c3c;
}

.modal-body {
  padding: 20px;
  overflow-y: auto;
  flex: 1;
}

.modal-body::-webkit-scrollbar {
  width: 8px;
}

.modal-body::-webkit-scrollbar-track {
  background: rgba(255,255,255,0.1);
  border-radius: 10px;
}

.modal-body::-webkit-scrollbar-thumb {
  background: cyan;
  border-radius: 10px;
}

.modal-footer {
  padding: 15px 20px;
  border-top: 1px solid rgba(255,255,255,0.1);
  text-align: center;
}

.log-item {
  background: rgba(255,255,255,0.1);
  padding: 15px;
  margin-bottom: 10px;
  border-radius: 5px;
  border-left: 4px solid cyan;
}

.log-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 10px;
}

.log-time {
  font-size: 12px;
  color: #95a5a6;
}

/* ── STATE BOXES (fitur baru) ── */
.empty-log {
  text-align: center;
  color: #95a5a6;
  padding: 40px;
  font-style: italic;
}

.loading {
  text-align: center;
  color: cyan;
  padding: 40px;
  font-size: 18px;
}

.state-box {
  text-align: center;
  padding: 40px 20px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}
.state-icon { font-size: 32px; opacity: 0.6; }
.state-title { font-size: 16px; font-weight: bold; color: white; }
.state-sub { font-size: 13px; color: #95a5a6; line-height: 1.6; }

.spinner {
  width: 30px; height: 30px;
  border: 3px solid rgba(0,255,255,0.2);
  border-top-color: cyan;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  margin: 0 auto;
}
@keyframes spin { to { transform: rotate(360deg); } }
</style>

</head>
<body>

<h1>🔥 MONITORING REALTIME IOT</h1>
<h2>Dashboard Monitoring Suhu, Kelembaban & Gas</h2>

<!-- Indikator koneksi ESP32 -->
<div class="conn-bar">
  <div class="conn-dot" id="connDot"></div>
  <span class="conn-label" id="connLabel">Menghubungkan ke ESP32...</span>
</div>

<div class="container">

  <div class="card">
    <h3>🌡 Suhu (°C)</h3>
    <div id="suhu" class="value">0</div>
    <canvas id="suhuChart"></canvas>
  </div>

  <div class="card">
    <h3>💧 Kelembaban (%)</h3>
    <div id="lembab" class="value">0</div>
    <canvas id="lembabChart"></canvas>
  </div>

  <div class="card">
    <h3>🧯 Gas (ppm)</h3>
    <div id="gas" class="value">0</div>
    <div id="gasStatus" class="status aman">AMAN</div>
    <canvas id="gasChart"></canvas>
  </div>

</div>

<h3 class="update-time">Update: <span id="waktu">-</span></h3>

<div class="view-log-btn">
  <button class="btn btn-primary" onclick="openModal()">📋 Lihat Log Perubahan Status</button>
</div>

<!-- Modal -->
<div id="logModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2>📋 Log Perubahan Status</h2>
      <button class="close" onclick="closeModal()">&times;</button>
    </div>
    <div class="modal-body" id="modalLogList">
      <div class="loading">Memuat data...</div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-primary" onclick="refreshLogs()">🔄 Refresh</button>
    </div>
  </div>
</div>

<script>
/* ================= CONFIG ================= */
// Ganti sesuai setup kamu:
const AMBILDATA_URL = "ambildata.php"; // PHP perantara ke ESP32
const LOG_URL       = "kirimdata.php";      // PHP ambil log dari database

/* ================= CHART ================= */
const suhuChart = new Chart(document.getElementById('suhuChart'), {
  type: 'line',
  data: { 
    labels: [], 
    datasets: [{ 
      label: 'Suhu (°C)', 
      data: [],
      borderColor: '#ff9800',
      backgroundColor: 'rgba(255, 152, 0, 0.1)',
      tension: 0.4
    }] 
  },
  options: {
    responsive: true,
    animation: { duration: 750, easing: 'easeInOutQuart' },
    plugins: { legend: { labels: { color: 'white' } } },
    scales: {
      y: { 
        min: 0, max: 50,
        ticks: { color: 'white', stepSize: 10 },
        grid: { color: 'rgba(255,255,255,0.1)' }
      },
      x: { ticks: { color: 'white' }, grid: { color: 'rgba(255,255,255,0.1)' } }
    }
  }
});

const lembabChart = new Chart(document.getElementById('lembabChart'), {
  type: 'line',
  data: { 
    labels: [], 
    datasets: [{ 
      label: 'Kelembaban (%)', 
      data: [],
      borderColor: '#2196f3',
      backgroundColor: 'rgba(33, 150, 243, 0.1)',
      tension: 0.4
    }] 
  },
  options: {
    responsive: true,
    animation: { duration: 750, easing: 'easeInOutQuart' },
    plugins: { legend: { labels: { color: 'white' } } },
    scales: {
      y: { 
        min: 0, max: 100,
        ticks: { color: 'white', stepSize: 10 },
        grid: { color: 'rgba(255,255,255,0.1)' }
      },
      x: { ticks: { color: 'white' }, grid: { color: 'rgba(255,255,255,0.1)' } }
    }
  }
});

const gasChart = new Chart(document.getElementById('gasChart'), {
  type: 'line',
  data: { 
    labels: [], 
    datasets: [{ 
      label: 'Gas (ppm)', 
      data: [],
      borderColor: '#f44336',
      backgroundColor: 'rgba(244, 67, 54, 0.1)',
      tension: 0.4
    }] 
  },
  options: {
    responsive: true,
    animation: { duration: 750, easing: 'easeInOutQuart' },
    plugins: { legend: { labels: { color: 'white' } } },
    scales: {
      y: { 
        min: 0, max: 4000,
        ticks: { color: 'white', stepSize: 500 },
        grid: { color: 'rgba(255,255,255,0.1)' }
      },
      x: { ticks: { color: 'white' }, grid: { color: 'rgba(255,255,255,0.1)' } }
    }
  }
});

/* ================= KONEKSI UI ================= */
let _online = null;

function setConnection(online) {
  if (_online === online) return;
  _online = online;
  const dot   = document.getElementById('connDot');
  const label = document.getElementById('connLabel');
  dot.className   = 'conn-dot ' + (online ? 'online' : 'offline');
  label.textContent = online ? 'ESP32 Terhubung' : 'ESP32 Offline — menunggu koneksi...';
}

/* ================= MODAL FUNCTIONS ================= */
function openModal() {
  document.getElementById('logModal').style.display = 'block';
  loadModalLogs();
}

function closeModal() {
  document.getElementById('logModal').style.display = 'none';
}

window.onclick = function(event) {
  const modal = document.getElementById('logModal');
  if (event.target == modal) closeModal();
}

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeModal();
});

/* ================= LOAD LOGS (dengan state handling) ================= */
async function loadModalLogs() {
  const modalLogList = document.getElementById('modalLogList');

  // State: loading
  modalLogList.innerHTML = `
    <div class="state-box">
      <div class="spinner"></div>
      <div class="state-title">Memuat data log...</div>
    </div>`;

  try {
    const res = await fetch(LOG_URL, { signal: AbortSignal.timeout(5000) });

    if (!res.ok) throw new Error('Server error: HTTP ' + res.status);

    let logs;
    try {
      logs = await res.json();
    } catch {
      throw new Error('Format data tidak valid (bukan JSON)');
    }

    // State: kosong
    if (!logs || !Array.isArray(logs) || logs.length === 0) {
      modalLogList.innerHTML = `
        <div class="state-box">
          <div class="state-icon">📭</div>
          <div class="state-title">Belum ada log</div>
          <div class="state-sub">Belum ada perubahan status yang tercatat<br>di database saat ini.</div>
        </div>`;
      return;
    }

    // State: isi log
    modalLogList.innerHTML = '';
    logs.forEach((log) => {
      const logItem = document.createElement('div');
      logItem.className = 'log-item';

      const status    = (log.status || 'Aman');
      const statusLow = status.toLowerCase();
      let statusColor = '#2ecc71'; // default aman
      if (statusLow.includes('bahaya'))     statusColor = '#e74c3c';
      if (statusLow.includes('peringatan')) statusColor = '#f39c12';

      logItem.innerHTML = `
        <div class="log-header">
          <div>
            <div style="font-size: 16px; font-weight: bold; margin-bottom: 5px;">
              Status: <span style="color: ${statusColor};">${status}</span>
            </div>
            <div class="log-time">${log.waktu || '-'}</div>
          </div>
        </div>
        ${log.suhu != null
          ? `<div style="font-size:12px;color:#95a5a6;margin-top:4px">
               Suhu: ${log.suhu}°C &nbsp;|&nbsp; Kelembaban: ${log.kelembaban}% &nbsp;|&nbsp; Gas: ${log.gas} ppm
             </div>`
          : ''}`;
      modalLogList.appendChild(logItem);
    });

  } catch (err) {
    // State: error
    const isNet = err.name === 'TypeError' || err.name === 'AbortError';
    modalLogList.innerHTML = `
      <div class="state-box">
        <div class="state-icon">${isNet ? '🔌' : '⚠️'}</div>
        <div class="state-title">${isNet ? 'Tidak dapat terhubung ke server' : 'Gagal memuat log'}</div>
        <div class="state-sub">${err.message}<br><br>Pastikan file <code>${LOG_URL}</code> tersedia.</div>
      </div>`;
    console.warn('[LOG]', err.message);
  }
}

function refreshLogs() {
  loadModalLogs();
}

/* ================= LOAD DATA SENSOR ================= */
let lastData = { suhu: 0, kelembaban: 0, gas: 0 };

async function loadData() {
  try {
    const res = await fetch(AMBILDATA_URL, { signal: AbortSignal.timeout(2500) });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();

    // Cek apakah ESP32 offline (dari ambildata.php)
    if (data.error) {
      setConnection(false);
      return;
    }

    setConnection(true);

    const time = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

    document.getElementById("suhu").innerHTML   = data.suhu;
    document.getElementById("lembab").innerHTML = data.kelembaban;
    document.getElementById("gas").innerHTML    = data.gas;
    document.getElementById("waktu").innerHTML  = data.waktu || time;

    // Update chart hanya jika data berubah
    if (data.suhu !== lastData.suhu || data.kelembaban !== lastData.kelembaban || data.gas !== lastData.gas) {
      suhuChart.data.labels.push(time);
      suhuChart.data.datasets[0].data.push(data.suhu);

      lembabChart.data.labels.push(time);
      lembabChart.data.datasets[0].data.push(data.kelembaban);

      gasChart.data.labels.push(time);
      gasChart.data.datasets[0].data.push(data.gas);

      if (suhuChart.data.labels.length > 10) {
        suhuChart.data.labels.shift();
        suhuChart.data.datasets[0].data.shift();
        lembabChart.data.labels.shift();
        lembabChart.data.datasets[0].data.shift();
        gasChart.data.labels.shift();
        gasChart.data.datasets[0].data.shift();
      }

      suhuChart.update();
      lembabChart.update();
      gasChart.update();

      lastData = { suhu: data.suhu, kelembaban: data.kelembaban, gas: data.gas };
    }

    // Update gas status
    if (data.gas > 2000) {
      document.getElementById('gasStatus').innerText  = "BAHAYA";
      document.getElementById('gasStatus').className  = "status bahaya";
      document.body.style.background = "#1a0a0a";
    } 
    else if (data.gas > 1000) {
      document.getElementById('gasStatus').innerText  = "PERINGATAN";
      document.getElementById('gasStatus').className  = "status warning";
      document.body.style.background = "#1a1a0a";
    }
    else {
      document.getElementById('gasStatus').innerText  = "AMAN";
      document.getElementById('gasStatus').className  = "status aman";
      document.body.style.background = "#0a0f1f";
    }

  } catch (err) {
    setConnection(false);
    console.warn('[SENSOR]', err.message);
    // Data lama tetap tampil, tidak di-reset
  }
}

/* ================= INITIALIZE ================= */
setInterval(loadData, 1000);
loadData();
</script>

</body>
</html>