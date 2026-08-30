<?php
/**
 * Directory Lister — Dark/Light Theme File Manager
 * Single-file PHP directory listing with theme toggle, download handler, and search.
 */

// ── Configuration ──────────────────────────────────────────────
define('ROOT_DIR', __DIR__);
define('TITLE',    'Directory Lister');

// Files to never show in listing
$HIDDEN_FILES = ['index.php', '.htaccess'];

// ── Download handler ───────────────────────────────────────────
if (isset($_GET['download'])) {
    $file = $_GET['download'];
    $file = str_replace('\\', '/', $file);
    $file = preg_replace('#/+#', '/', $file);
    $file = ltrim($file, '/');

    if (strpos($file, '..') !== false) {
        http_response_code(403);
        exit('403 Forbidden');
    }

    $realFile = realpath(ROOT_DIR . '/' . $file);
    if ($realFile === false || strpos($realFile, realpath(ROOT_DIR)) !== 0) {
        http_response_code(404);
        exit('404 Not Found');
    }
    if (!is_file($realFile)) {
        http_response_code(404);
        exit('404 Not Found');
    }

    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($realFile) . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($realFile));
    readfile($realFile);
    exit;
}

// ── Sanitize ?dir= parameter ───────────────────────────────────
$dir = isset($_GET['dir']) ? $_GET['dir'] : '/';
$dir = str_replace('\\', '/', $dir);
$dir = preg_replace('#/+#', '/', $dir);
$dir = rtrim($dir, '/');
if ($dir === '') $dir = '/';

if (strpos($dir, '..') !== false) {
    http_response_code(403);
    exit('403 Forbidden — Directory traversal not allowed.');
}

$realDir = realpath(ROOT_DIR . $dir);
if ($realDir === false || strpos($realDir, realpath(ROOT_DIR)) !== 0) {
    http_response_code(403);
    exit('403 Forbidden — Access denied.');
}

// ── Sort parameters ────────────────────────────────────────────
$sortBy  = isset($_GET['sort'])  ? $_GET['sort']  : 'name';
$sortOrd = isset($_GET['order']) ? $_GET['order'] : 'asc';
if (!in_array($sortBy,  ['name', 'size', 'date'])) $sortBy  = 'name';
if (!in_array($sortOrd, ['asc',  'desc']))          $sortOrd = 'asc';

// ── Read directory ─────────────────────────────────────────────
$entries = [];
$items   = @scandir($realDir);
if ($items === false) {
    http_response_code(403);
    exit('403 Forbidden — Cannot read directory.');
}

foreach ($items as $item) {
    if ($item === '.') continue;
    if (in_array($item, $HIDDEN_FILES)) continue;
    $fullPath = $realDir . '/' . $item;
    $isDir    = is_dir($fullPath);
    $entries[] = [
        'name'  => $item,
        'isDir' => $isDir,
        'size'  => $isDir ? 0 : (filesize($fullPath) ?: 0),
        'date'  => filemtime($fullPath) ?: 0,
    ];
}

// ── Sort: folders first, then by chosen column ────────────────
usort($entries, function ($a, $b) use ($sortBy, $sortOrd) {
    if ($a['isDir'] !== $b['isDir']) return $a['isDir'] ? -1 : 1;
    $cmp = 0;
    switch ($sortBy) {
        case 'size': $cmp = $a['size'] <=> $b['size']; break;
        case 'date': $cmp = $a['date'] <=> $b['date']; break;
        default:     $cmp = strcasecmp($a['name'], $b['name']);
    }
    return $sortOrd === 'desc' ? -$cmp : $cmp;
});

// ── Helpers ────────────────────────────────────────────────────
function humanSize($bytes) {
    if ($bytes === 0) return '—';
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, ($i > 0 ? 2 : 0)) . ' ' . $units[$i];
}

function formatDate($ts) {
    return $ts ? date('Y-m-d H:i:s', $ts) : '—';
}

function sortUrl($col, $currentSort, $currentOrd, $dir) {
    $newOrd = ($currentSort === $col && $currentOrd === 'asc') ? 'desc' : 'asc';
    return '?dir=' . urlencode($dir) . '&sort=' . $col . '&order=' . $newOrd;
}

function sortIndicator($col, $currentSort, $currentOrd) {
    if ($currentSort !== $col) return '';
    return $currentOrd === 'asc' ? ' ▲' : ' ▼';
}

// File extension → icon type mapping
function getFileType($name, $isDir) {
    if ($isDir) return 'folder';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $map = [
        'md'   => 'md',    'markdown' => 'md',
        'json' => 'json',
        'zip'  => 'archive', 'rar' => 'archive', '7z' => 'archive', 'tar' => 'archive', 'gz' => 'archive',
        'exe'  => 'exe',   'msi' => 'exe', 'apk' => 'exe',
        'lock' => 'lock',
        'svg'  => 'image', 'png' => 'image', 'jpg' => 'image', 'jpeg' => 'image', 'gif' => 'image', 'webp' => 'image', 'bmp' => 'image', 'ico' => 'image',
        'pdf'  => 'pdf',
        'txt'  => 'text', 'log' => 'text', 'csv' => 'text',
        'php'  => 'code', 'js' => 'code', 'ts' => 'code', 'py' => 'code', 'rb' => 'code', 'go' => 'code', 'rs' => 'code', 'java' => 'code', 'c' => 'code', 'cpp' => 'code', 'h' => 'code', 'css' => 'code', 'html' => 'code', 'xml' => 'code', 'yaml' => 'code', 'yml' => 'code', 'sh' => 'code', 'bat' => 'code',
        'mp3'  => 'audio', 'wav' => 'audio', 'flac' => 'audio', 'ogg' => 'audio',
        'mp4'  => 'video', 'avi' => 'video', 'mkv' => 'video', 'mov' => 'video',
    ];
    return isset($map[$ext]) ? $map[$ext] : 'generic';
}

// ── SVG icon definitions (use CSS vars for theme-aware coloring) ──
function svgIcon($type) {
    $c = 'var(--icon-color)';
    $icons = [
        'folder' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>',
        'md'     => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14,2 14,8 20,8"/><text x="7" y="17" font-size="7" fill="'.$c.'" stroke="none" font-family="monospace" font-weight="bold">MD</text></svg>',
        'json'   => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14,2 14,8 20,8"/><text x="6" y="17" font-size="6" fill="'.$c.'" stroke="none" font-family="monospace" font-weight="bold">{ }</text></svg>',
        'archive'=> '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14,2 14,8 20,8"/><rect x="8" y="12" width="8" height="6" rx="1" stroke-dasharray="2 1"/></svg>',
        'exe'    => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14,2 14,8 20,8"/><circle cx="12" cy="15" r="3" fill="'.$c.'" stroke="none" opacity="0.3"/></svg>',
        'lock'   => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
        'image'  => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21,15 16,10 5,21"/></svg>',
        'pdf'    => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14,2 14,8 20,8"/><text x="7" y="17" font-size="7" fill="'.$c.'" stroke="none" font-family="monospace" font-weight="bold">PDF</text></svg>',
        'text'   => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14,2 14,8 20,8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>',
        'code'   => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16,18 22,12 16,6"/><polyline points="8,6 2,12 8,18"/></svg>',
        'audio'  => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>',
        'video'  => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><line x1="2" y1="7" x2="7" y2="7"/><line x1="2" y1="17" x2="7" y2="17"/><line x1="17" y1="7" x2="22" y2="7"/><line x1="17" y1="17" x2="22" y2="17"/></svg>',
        'generic'=> '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="'.$c.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14,2 14,8 20,8"/></svg>',
    ];
    return $icons[$type] ?? $icons['generic'];
}

// ── Build breadcrumb links ─────────────────────────────────────
$parts       = array_filter(explode('/', $dir));
$breadcrumbs = [['label' => 'Home', 'path' => '/']];
$trail       = '/';
foreach ($parts as $part) {
    $trail .= $part . '/';
    $breadcrumbs[] = ['label' => $part, 'path' => rtrim($trail, '/')];
}
?><!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars(TITLE . ' — ' . $dir) ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0}

/* ── Dark Theme (default) ─────────────────────────────────── */
:root{
  --bg:#0f1117;--bg-secondary:#1a1c25;--bg3:#22252f;
  --accent:#7c3aed;--accent-light:#8b5cf6;--accent-dark:#6d28d9;
  --text:#e2e8f0;--text-dim:#94a3b8;--text-muted:#475569;
  --border:#2d3148;
  --row-hover:#7c3aed;--row-hover-text:#fff;
  --search-bg:rgba(255,255,255,0.15);--search-focus:rgba(255,255,255,0.25);
  --search-placeholder:rgba(255,255,255,0.5);--search-text:#fff;
  --icon-color:#8b5cf6;
  --navbar-text:#fff;--navbar-icon:rgba(255,255,255,0.7);
  --subnav-text:rgba(255,255,255,0.8);--subnav-sep:rgba(255,255,255,0.4);
  --subnav-current:#fff;--subnav-dl:rgba(255,255,255,0.6);
  --thead-bg:var(--bg3);--thead-text:var(--text-dim);
  --row-border:rgba(45,49,72,0.5);
  --info-btn-bg:rgba(255,255,255,0.15);--info-btn-color:#fff;
}

/* ── Light Theme ──────────────────────────────────────────── */
[data-theme="light"]{
  --bg:#ffffff;--bg-secondary:#f8f9fa;--bg3:#f1f3f5;
  --accent:#1e88e5;--accent-light:#2196f3;--accent-dark:#1976d2;
  --text:#1a1a2e;--text-dim:#495057;--text-muted:#868e96;
  --border:#dee2e6;
  --row-hover:#eef1f5;--row-hover-text:#1a1a2e;
  --search-bg:rgba(0,0,0,0.12);--search-focus:rgba(0,0,0,0.18);
  --search-placeholder:rgba(255,255,255,0.7);--search-text:#fff;
  --icon-color:#1a1a2e;
  --navbar-text:#fff;--navbar-icon:rgba(255,255,255,0.85);
  --subnav-text:rgba(255,255,255,0.85);--subnav-sep:rgba(255,255,255,0.5);
  --subnav-current:#fff;--subnav-dl:rgba(255,255,255,0.7);
  --thead-bg:#ffffff;--thead-text:#1a1a2e;
  --row-border:#e9ecef;
  --info-btn-bg:#d0d5dd;--info-btn-color:#1a1a2e;
}

body{
  font-family:'JetBrains Mono','Fira Code','SF Mono','Cascadia Code','Courier New',monospace;
  font-size:13px;background:var(--bg);color:var(--text);
  min-height:100vh;display:flex;flex-direction:column;
  transition:background .25s,color .25s;
}
a{color:var(--text);text-decoration:none}
a:hover{color:var(--accent-light)}

/* ── Top Navbar ────────────────────────────────────────────── */
.topbar{
  background:var(--accent);display:flex;align-items:center;
  padding:0 20px;height:56px;gap:16px;flex-shrink:0;
  transition:background .25s;
}
.topbar-logo{
  width:36px;height:36px;display:flex;align-items:center;justify-content:center;
  flex-shrink:0;
}
.topbar-logo svg{width:28px;height:28px}
.search-box{
  flex:1;max-width:600px;margin:0 auto;position:relative;
}
.search-box input{
  width:100%;padding:10px 16px 10px 40px;border:none;border-radius:8px;
  background:var(--search-bg);color:var(--search-text);
  font-family:inherit;font-size:13px;
  outline:none;transition:background .2s;
}
.search-box input::placeholder{color:var(--search-placeholder)}
.search-box input:focus{background:var(--search-focus)}
.search-box .search-icon{
  position:absolute;left:12px;top:50%;transform:translateY(-50%);
  opacity:0.5;pointer-events:none;
}
.topbar-right{
  display:flex;align-items:center;gap:10px;flex-shrink:0;
}

/* ── Theme Toggle Button ──────────────────────────────────── */
.theme-toggle{
  width:36px;height:36px;border:none;border-radius:50%;cursor:pointer;
  background:rgba(255,255,255,0.15);display:flex;align-items:center;
  justify-content:center;transition:background .2s;
}
.theme-toggle:hover{background:rgba(255,255,255,0.3)}
.theme-toggle svg{width:20px;height:20px}
/* Light mode: slightly darker bg for contrast on blue navbar */
[data-theme="light"] .theme-toggle{
  background:rgba(0,0,0,0.1);
}
[data-theme="light"] .theme-toggle:hover{
  background:rgba(0,0,0,0.2);
}
.theme-toggle .bulb-off{display:none}
.theme-toggle .bulb-on{display:block}
[data-theme="light"] .theme-toggle .bulb-off{display:block}
[data-theme="light"] .theme-toggle .bulb-on{display:none}

/* ── Secondary Nav / Breadcrumbs ───────────────────────────── */
.subnav{
  background:var(--accent-dark);display:flex;align-items:center;
  justify-content:space-between;padding:0 20px;height:42px;flex-shrink:0;
  transition:background .25s;
}
.breadcrumb{display:flex;align-items:center;gap:4px;font-size:13px;flex-wrap:wrap}
.breadcrumb a{color:var(--subnav-text)}
.breadcrumb a:hover{color:#fff}
.breadcrumb .sep{color:var(--subnav-sep);margin:0 2px}
.breadcrumb .current{color:var(--subnav-current);font-weight:600}
.dl-btn{
  color:var(--subnav-dl);cursor:pointer;
  display:flex;align-items:center;transition:color .2s;
}
.dl-btn:hover{color:#fff}

/* ── Table ─────────────────────────────────────────────────── */
.table-wrap{flex:1;overflow-x:auto;padding:0}
table{width:100%;border-collapse:collapse;min-width:600px}
thead th{
  background:var(--thead-bg);color:var(--thead-text);padding:10px 20px;
  text-align:left;font-weight:600;font-size:12px;text-transform:uppercase;
  letter-spacing:0.5px;border-bottom:1px solid var(--border);
  position:sticky;top:0;z-index:1;white-space:nowrap;
  transition:background .25s,color .25s;
}
thead th a{color:inherit;display:inline-flex;align-items:center;gap:4px}
thead th a:hover{color:var(--text)}
thead th.r{text-align:right}
tbody tr{border-bottom:1px solid var(--row-border);transition:background .15s}
tbody tr:hover{background:var(--row-hover);color:var(--row-hover-text)}
tbody tr:hover a{color:var(--row-hover-text)}
tbody tr:hover .info-btn{opacity:1;transform:translateX(0)}
tbody tr.hidden{display:none}
td{padding:12px 20px;vertical-align:middle}
td.r{text-align:right;white-space:nowrap}
td.name{display:flex;align-items:center;gap:10px}
.icon-wrap{flex-shrink:0;width:20px;height:20px;display:flex;align-items:center;justify-content:center}
.name-text{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.dir-link{font-weight:500}

/* ── Info Button (appears on row hover) ────────────────────── */
.info-cell{position:relative}
.info-btn{
  position:absolute;left:50%;top:50%;transform:translate(-50%,-50%) translateX(8px);
  width:26px;height:26px;border-radius:50%;border:none;cursor:pointer;
  background:var(--info-btn-bg);color:var(--info-btn-color);
  display:flex;align-items:center;justify-content:center;
  opacity:0;transition:opacity .2s,transform .2s;
  font-size:13px;font-weight:700;font-family:inherit;
}
.info-btn:hover{filter:brightness(0.9)}

/* ── Empty state ───────────────────────────────────────────── */
.empty{
  text-align:center;padding:60px 20px;color:var(--text-muted);
}

/* ── Responsive ────────────────────────────────────────────── */
@media(max-width:768px){
  .topbar{padding:0 12px;height:50px}
  .search-box input{padding:8px 12px 8px 36px;font-size:12px}
  .subnav{padding:0 12px;height:38px}
  .breadcrumb{font-size:12px}
  table{min-width:auto}
  thead th{padding:8px 12px;font-size:11px}
  td{padding:10px 12px}
  .col-date{display:none}
  thead .col-date{display:none}
}
@media(max-width:480px){
  td.size{display:none}
  thead .col-size{display:none}
  td{padding:10px 12px}
}
</style>
</head>
<body>

<!-- Top Bar -->
<div class="topbar">
  <div class="topbar-logo">
    <svg viewBox="0 0 24 24" fill="none" stroke="var(--navbar-text)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-6l-2-2H5a2 2 0 0 0-2 2z"/>
      <path d="M12 11v6" stroke-width="1.5" opacity="0.6"/>
      <path d="M9 14h6" stroke-width="1.5" opacity="0.6"/>
    </svg>
  </div>
  <div class="search-box">
    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--navbar-text)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
    </svg>
    <input type="text" id="searchInput" placeholder="Search..." autocomplete="off">
  </div>
  <div class="topbar-right">
    <button class="theme-toggle" id="themeToggle" aria-label="Toggle theme">
      <!-- Bulb ON (light mode active — show filled bulb) -->
      <svg class="bulb-on" width="20" height="20" viewBox="0 0 24 24" fill="#facc15" stroke="#facc15" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21h6"/>
        <path d="M9 18h6"/>
        <path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z" fill="#facc15"/>
      </svg>
      <!-- Bulb OFF (dark mode — show outline/dim bulb) -->
      <svg class="bulb-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--navbar-text)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21h6"/>
        <path d="M9 18h6"/>
        <path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/>
      </svg>
    </button>
  </div>
</div>

<!-- Sub Navigation / Breadcrumbs -->
<div class="subnav">
  <div class="breadcrumb">
    <?php foreach ($breadcrumbs as $i => $bc): ?>
      <?php if ($i > 0): ?><span class="sep">/</span><?php endif; ?>
      <?php if ($i < count($breadcrumbs) - 1): ?>
        <a href="?dir=<?= urlencode($bc['path']) ?>"><?= htmlspecialchars($bc['label']) ?></a>
      <?php else: ?>
        <span class="current"><?= htmlspecialchars($bc['label']) ?></span>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="dl-btn" title="Download all as ZIP (placeholder)">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7,10 12,15 17,10"/><line x1="12" y1="15" x2="12" y2="3"/>
    </svg>
  </div>
</div>

<!-- File Table -->
<div class="table-wrap">
<table>
<thead>
<tr>
  <th><a href="<?= sortUrl('name', $sortBy, $sortOrd, $dir) ?>">File Name<?= sortIndicator('name', $sortBy, $sortOrd) ?></a></th>
  <th class="r col-size"><a href="<?= sortUrl('size', $sortBy, $sortOrd, $dir) ?>">Size<?= sortIndicator('size', $sortBy, $sortOrd) ?></a></th>
  <th class="r col-date"><a href="<?= sortUrl('date', $sortBy, $sortOrd, $dir) ?>">Date<?= sortIndicator('date', $sortBy, $sortOrd) ?></a></th>
</tr>
</thead>
<tbody id="fileList">
<?php if ($dir !== '/'): ?>
<tr>
  <td class="name">
    <span class="icon-wrap"></span>
    <a href="?dir=<?= urlencode(dirname($dir) === '/' ? '/' : dirname($dir)) ?>" class="name-text">..</a>
  </td>
  <td class="r size info-cell">
    <button class="info-btn" tabindex="-1">i</button>
    —
  </td>
  <td class="r col-date"></td>
</tr>
<?php endif; ?>
<?php foreach ($entries as $e):
  $type = getFileType($e['name'], $e['isDir']);
  $icon = svgIcon($type);
  if ($e['isDir']) {
      $link = '?dir=' . urlencode(rtrim($dir . '/' . $e['name'], '/'));
      $displayName = $e['name'] . '/';
  } else {
      $link = '?download=' . urlencode(rtrim($dir, '/') . '/' . $e['name']);
      $displayName = $e['name'];
  }
?>
<tr>
  <td class="name">
    <span class="icon-wrap"><?= $icon ?></span>
    <?php if ($e['isDir']): ?>
    <a href="<?= htmlspecialchars($link) ?>" class="name-text dir-link"><?= htmlspecialchars($displayName) ?></a>
    <?php else: ?>
    <a href="<?= htmlspecialchars($link) ?>" class="name-text"><?= htmlspecialchars($displayName) ?></a>
    <?php endif; ?>
  </td>
  <td class="r size info-cell">
    <button class="info-btn" tabindex="-1">i</button>
    <?= $e['isDir'] ? '—' : humanSize($e['size']) ?>
  </td>
  <td class="r col-date"><?= formatDate($e['date']) ?></td>
</tr>
<?php endforeach; ?>
<?php if (empty($entries)): ?>
<tr><td colspan="3" class="empty">This directory is empty.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

<script>
// ── Theme Toggle ─────────────────────────────────────────────
(function(){
  var currentTheme = 'dark';
  var html = document.documentElement;
  var btn = document.getElementById('themeToggle');

  btn.addEventListener('click', function(){
    currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', currentTheme);
  });
})();

// ── Client-side search filter ────────────────────────────────
(function(){
  var input = document.getElementById('searchInput');
  var rows  = document.querySelectorAll('#fileList tr');
  input.addEventListener('input', function(){
    var q = this.value.toLowerCase();
    for(var i=0;i<rows.length;i++){
      var name = rows[i].querySelector('.name-text');
      if(!name){rows[i].classList.remove('hidden');continue;}
      var text = name.textContent.toLowerCase();
      rows[i].classList.toggle('hidden', q !== '' && text.indexOf(q) === -1);
    }
  });
})();
</script>
</body>
</html>