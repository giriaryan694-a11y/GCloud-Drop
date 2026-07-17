<?php
/**
 * ============================================================
 *  Simple PHP File Upload Server  (single-file version)
 *  Made By Aryan Giri | giriaryan694-a11y
 * ============================================================
 *  - Accepts any file type / any size (limited only by php.ini)
 *  - Drag & drop + click-to-browse, multi-file
 *  - Mobile responsive, dark / light / eye-saver theme toggle
 *  - Live disk storage stats
 *  - Run with:  php -S 0.0.0.0:8080
 * ============================================================
 */

// ---------- runtime-settable limits (raise for big files/slow connections) ----------
@ini_set('max_execution_time', '3600');
@ini_set('max_input_time', '3600');
@set_time_limit(3600);
@ini_set('memory_limit', '512M');

$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// ---------- catch oversized uploads that PHP already dropped ----------
// When Content-Length exceeds post_max_size, PHP wipes $_POST/$_FILES
// *before* this script runs, and (if display_errors is on) prints an
// ugly raw warning instead of returning our JSON. Detect that case here.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)) {
    $contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
    if ($contentLength > 0) {
        http_response_code(413);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error'   => 'File is too large for the server\'s current limits '
                . '(post_max_size = ' . ini_get('post_max_size')
                . ', upload_max_filesize = ' . ini_get('upload_max_filesize') . '). '
                . 'Restart the server with higher limits — see README.md.',
        ]);
        exit;
    }
}

// ---------- helper: human readable bytes ----------
function humanBytes($bytes) {
    if ($bytes <= 0) return "0 B";
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = min(floor(log($bytes, 1024)), count($units) - 1);
    return round($bytes / (1024 ** $i), 2) . ' ' . $units[$i];
}

// ================== AJAX ENDPOINTS ==================

if (isset($_GET['action']) && $_GET['action'] === 'storage') {
    header('Content-Type: application/json; charset=utf-8');
    $free  = @disk_free_space($uploadDir);
    $total = @disk_total_space($uploadDir);
    $used  = ($free !== false && $total !== false) ? $total - $free : null;
    echo json_encode([
        'free'        => $free !== false ? humanBytes($free) : 'N/A',
        'total'       => $total !== false ? humanBytes($total) : 'N/A',
        'used'        => $used !== null ? humanBytes($used) : 'N/A',
        'percentUsed' => ($free !== false && $total) ? round(($used / $total) * 100, 1) : null,
    ]);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'list') {
    header('Content-Type: application/json; charset=utf-8');
    $files = [];
    foreach (scandir($uploadDir) as $f) {
        if ($f === '.' || $f === '..') continue;
        $path = $uploadDir . $f;
        $files[] = [
            'name' => $f,
            'size' => humanBytes(filesize($path)),
            'time' => date('Y-m-d H:i:s', filemtime($path)),
        ];
    }
    usort($files, fn($a, $b) => strcmp($b['time'], $a['time']));
    echo json_encode(['files' => $files]);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['name'])) {
    header('Content-Type: application/json; charset=utf-8');
    $name = basename($_POST['name']); // strip path traversal
    $target = $uploadDir . $name;
    if (is_file($target)) {
        unlink($target);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'File not found']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    header('Content-Type: application/json; charset=utf-8');
    $file = $_FILES['file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Upload error code: ' . $file['error']]);
        exit;
    }

    $safeName = basename($file['name']);
    $safeName = preg_replace('/[^A-Za-z0-9._\-]/', '_', $safeName);
    $destination = $uploadDir . $safeName;

    if (file_exists($destination)) {
        $info = pathinfo($safeName);
        $ext  = isset($info['extension']) ? '.' . $info['extension'] : '';
        $base = $info['filename'];
        $n = 1;
        do {
            $candidate = $uploadDir . $base . " ($n)" . $ext;
            $n++;
        } while (file_exists($candidate));
        $destination = $candidate;
        $safeName = basename($destination);
    }

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        echo json_encode(['success' => true, 'name' => $safeName, 'size' => humanBytes(filesize($destination))]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file']);
    }
    exit;
}

// ================== PAGE ==================
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>File Upload Server | Aryan Giri</title>
<style>
  :root[data-theme="dark"] {
    --bg: #0f1115; --bg-card: #181b21; --text: #e8e8e8; --text-dim: #9aa0a6;
    --accent: #4f8cff; --accent-2: #2ecc71; --border: #2a2e37; --danger: #ff5c5c;
  }
  :root[data-theme="light"] {
    --bg: #f4f5f7; --bg-card: #ffffff; --text: #1c1c1e; --text-dim: #55585e;
    --accent: #2563eb; --accent-2: #16a34a; --border: #dcdfe4; --danger: #dc2626;
  }
  :root[data-theme="eye"] {
    --bg: #fbf0d9; --bg-card: #f5e6c8; --text: #3b3220; --text-dim: #7a6a45;
    --accent: #b8860b; --accent-2: #6a8f3d; --border: #e0cfa0; --danger: #b34700;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0; font-family: -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    background: var(--bg); color: var(--text); transition: background .2s, color .2s;
    min-height: 100vh;
  }
  .topbar {
    display: flex; justify-content: space-between; align-items: center;
    padding: 14px 20px; border-bottom: 1px solid var(--border);
    flex-wrap: wrap; gap: 10px;
  }
  .topbar h1 { font-size: 1.3rem; margin: 0; }
  .theme-controls { display: flex; gap: 6px; }
  .theme-btn {
    background: var(--bg-card); border: 1px solid var(--border); color: var(--text);
    border-radius: 8px; padding: 6px 10px; cursor: pointer; font-size: 1rem;
  }
  .theme-btn:hover { border-color: var(--accent); }

  .container { max-width: 760px; margin: 0 auto; padding: 16px; }

  .storage-card, .drop-zone, .file-list-section {
    background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px;
    padding: 16px; margin-bottom: 16px;
  }
  .storage-card h2, .file-list-section h2 { margin: 0 0 10px; font-size: 1rem; color: var(--text-dim); }
  .storage-bar-outer {
    width: 100%; height: 10px; border-radius: 6px; background: var(--border); overflow: hidden;
  }
  .storage-bar-inner { height: 100%; width: 0%; background: var(--accent); transition: width .4s; }
  .storage-text { margin-top: 8px; font-size: .85rem; color: var(--text-dim); }

  .drop-zone {
    border: 2px dashed var(--border); text-align: center; padding: 30px 16px; cursor: pointer;
    transition: border-color .2s, background .2s;
  }
  .drop-zone.dragover { border-color: var(--accent); background: rgba(79,140,255,0.06); }
  .drop-icon { font-size: 2rem; margin-bottom: 6px; }
  .hint { color: var(--text-dim); font-size: .8rem; margin-top: 8px; }
  .btn {
    background: var(--accent); color: #fff; border: none; padding: 10px 18px;
    border-radius: 8px; font-size: .95rem; cursor: pointer;
  }
  .btn:hover { opacity: .9; }
  .btn.danger { background: var(--danger); padding: 6px 10px; font-size: .8rem; }

  .queue { display: flex; flex-direction: column; gap: 8px; }
  .queue-item {
    background: var(--bg-card); border: 1px solid var(--border); border-radius: 10px;
    padding: 10px 12px; font-size: .85rem;
  }
  .queue-item .qname {
    display: flex; justify-content: space-between; align-items: baseline;
    gap: 8px; margin-bottom: 6px;
  }
  .queue-item .qname span:first-child {
    min-width: 0; overflow-wrap: anywhere; word-break: break-all;
  }
  .queue-item .qname span:last-child { flex-shrink: 0; color: var(--text-dim); }
  .qbar-outer { height: 6px; background: var(--border); border-radius: 4px; overflow: hidden; }
  .qbar-inner { height: 100%; width: 0%; background: var(--accent-2); transition: width .2s; }
  .qstatus { font-size: .75rem; color: var(--text-dim); margin-top: 4px; }
  .qstatus.error { color: var(--danger); }
  .qstatus.done { color: var(--accent-2); }

  .file-list { display: flex; flex-direction: column; gap: 8px; }
  .file-row {
    display: flex; justify-content: space-between; align-items: center;
    border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; font-size: .85rem;
    gap: 8px; flex-wrap: wrap;
  }
  .file-row > div:first-child { min-width: 0; flex: 1 1 200px; }
  .file-row .fmeta { color: var(--text-dim); font-size: .75rem; }
  .file-row .fname { word-break: break-all; overflow-wrap: anywhere; }
  .file-row a { color: var(--accent); text-decoration: none; font-size: .8rem; margin-right: 8px; }
  .empty { color: var(--text-dim); font-size: .85rem; text-align: center; padding: 10px; }

  .footer {
    text-align: center; padding: 18px; color: var(--text-dim); font-size: .8rem;
    border-top: 1px solid var(--border); margin-top: 20px;
  }

  @media (max-width: 480px) {
    .topbar h1 { font-size: 1.1rem; }
    .drop-zone { padding: 22px 10px; }
  }
</style>
</head>
<body data-theme="dark">

  <header class="topbar">
    <h1>📁 File Upload Server</h1>
    <div class="theme-controls">
      <button id="themeDark" class="theme-btn" title="Dark mode">🌙</button>
      <button id="themeLight" class="theme-btn" title="Light mode">☀️</button>
      <button id="themeEye" class="theme-btn" title="Eye-saver mode">🟡</button>
    </div>
  </header>

  <main class="container">

    <section class="storage-card">
      <h2>Storage</h2>
      <div class="storage-bar-outer"><div class="storage-bar-inner" id="storageBar"></div></div>
      <div class="storage-text" id="storageText">Loading storage info...</div>
    </section>

    <section class="drop-zone" id="dropZone">
      <input type="file" id="fileInput" multiple hidden>
      <div class="drop-inner">
        <div class="drop-icon">⬆️</div>
        <p><strong>Drag & drop files here</strong></p>
        <p>or</p>
        <button id="browseBtn" class="btn" type="button">Choose Files</button>
        <p class="hint">Any file type. Any size (server limit applies).</p>
      </div>
    </section>

    <section class="queue" id="queue"></section>

    <section class="file-list-section">
      <h2>Uploaded Files</h2>
      <div id="fileList" class="file-list"><div class="empty">Loading...</div></div>
    </section>

  </main>

  <footer class="footer">
    Made By <strong>Aryan Giri</strong> | giriaryan694-a11y
  </footer>

<script>
(function () {
  const root = document.documentElement;
  const themeBtns = { dark: 'themeDark', light: 'themeLight', eye: 'themeEye' };
  function setTheme(t) {
    root.setAttribute('data-theme', t);
    document.body.setAttribute('data-theme', t);
    localStorage.setItem('theme', t); // note: this is per-browser, resets if cleared
  }
  Object.entries(themeBtns).forEach(([t, id]) => {
    document.getElementById(id).addEventListener('click', () => setTheme(t));
  });
  setTheme(localStorage.getItem('theme') || 'dark');

  const dropZone   = document.getElementById('dropZone');
  const fileInput  = document.getElementById('fileInput');
  const browseBtn  = document.getElementById('browseBtn');
  const queueEl    = document.getElementById('queue');
  const fileListEl = document.getElementById('fileList');
  const storageBar = document.getElementById('storageBar');
  const storageText= document.getElementById('storageText');

  browseBtn.addEventListener('click', () => fileInput.click());
  dropZone.addEventListener('click', (e) => { if (e.target === dropZone || e.target.closest('.drop-inner')) fileInput.click(); });

  fileInput.addEventListener('change', () => {
    if (fileInput.files.length) uploadFiles(fileInput.files);
    fileInput.value = '';
  });

  ['dragenter', 'dragover'].forEach(evt =>
    dropZone.addEventListener(evt, (e) => { e.preventDefault(); e.stopPropagation(); dropZone.classList.add('dragover'); })
  );
  ['dragleave', 'drop'].forEach(evt =>
    dropZone.addEventListener(evt, (e) => { e.preventDefault(); e.stopPropagation(); dropZone.classList.remove('dragover'); })
  );
  dropZone.addEventListener('drop', (e) => {
    const files = e.dataTransfer.files;
    if (files.length) uploadFiles(files);
  });

  function uploadFiles(fileList) {
    Array.from(fileList).forEach(uploadOne);
  }

  function uploadOne(file) {
    const item = document.createElement('div');
    item.className = 'queue-item';
    item.innerHTML = `
      <div class="qname"><span>${escapeHtml(file.name)}</span><span>${formatBytes(file.size)}</span></div>
      <div class="qbar-outer"><div class="qbar-inner"></div></div>
      <div class="qstatus">Uploading...</div>
    `;
    queueEl.prepend(item);
    const bar = item.querySelector('.qbar-inner');
    const status = item.querySelector('.qstatus');

    const xhr = new XMLHttpRequest();
    const form = new FormData();
    form.append('file', file);

    xhr.upload.addEventListener('progress', (e) => {
      if (e.lengthComputable) {
        const pct = Math.round((e.loaded / e.total) * 100);
        bar.style.width = pct + '%';
        status.textContent = pct + '%';
      }
    });

    xhr.addEventListener('load', () => {
      try {
        const res = JSON.parse(xhr.responseText);
        if (res.success) {
          bar.style.width = '100%';
          status.textContent = 'Done: ' + res.name;
          status.classList.add('done');
          refreshFileList();
          refreshStorage();
          setTimeout(() => item.remove(), 3000);
        } else {
          status.textContent = 'Error: ' + (res.error || 'Unknown error');
          status.classList.add('error');
        }
      } catch (err) {
        if (xhr.status === 413) {
          status.textContent = 'Error: File too large for current server limits. See README.md to raise post_max_size / upload_max_filesize.';
        } else {
          status.textContent = 'Error: server returned an unexpected response (HTTP ' + xhr.status + ')';
        }
        status.classList.add('error');
      }
    });

    xhr.addEventListener('error', () => {
      status.textContent = 'Network error';
      status.classList.add('error');
    });

    xhr.open('POST', window.location.pathname);
    xhr.send(form);
  }

  function refreshFileList() {
    fetch(window.location.pathname + '?action=list')
      .then(r => r.json())
      .then(data => {
        if (!data.files || !data.files.length) {
          fileListEl.innerHTML = '<div class="empty">No files uploaded yet.</div>';
          return;
        }
        fileListEl.innerHTML = data.files.map(f => `
          <div class="file-row">
            <div>
              <div class="fname">${escapeHtml(f.name)}</div>
              <div class="fmeta">${f.size} • ${f.time}</div>
            </div>
            <div>
              <a href="uploads/${encodeURIComponent(f.name)}" target="_blank" rel="noopener">Open</a>
              <a href="uploads/${encodeURIComponent(f.name)}" download>Download</a>
              <button class="btn danger" onclick="deleteFile('${escapeJs(f.name)}')">Delete</button>
            </div>
          </div>
        `).join('');
      })
      .catch(() => { fileListEl.innerHTML = '<div class="empty">Failed to load file list.</div>'; });
  }

  window.deleteFile = function (name) {
    if (!confirm('Delete "' + name + '"?')) return;
    const form = new FormData();
    form.append('action', 'delete');
    form.append('name', name);
    fetch(window.location.pathname, { method: 'POST', body: form })
      .then(r => r.json())
      .then(() => { refreshFileList(); refreshStorage(); });
  };

  function refreshStorage() {
    fetch(window.location.pathname + '?action=storage')
      .then(r => r.json())
      .then(data => {
        storageText.textContent = `Used: ${data.used} / ${data.total}  •  Free: ${data.free}`;
        storageBar.style.width = (data.percentUsed || 0) + '%';
      })
      .catch(() => { storageText.textContent = 'Storage info unavailable'; });
  }

  function formatBytes(bytes) {
    if (bytes === 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return (bytes / Math.pow(1024, i)).toFixed(2) + ' ' + units[i];
  }
  function escapeHtml(s) {
    return s.replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  }
  function escapeJs(s) { return s.replace(/'/g, "\\'"); }

  refreshFileList();
  refreshStorage();
  setInterval(refreshStorage, 15000);
})();
</script>
</body>
</html>
