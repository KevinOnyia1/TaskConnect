<?php
// ============================================================
// TaskConnect — Image Upload Debugger
// Place at: public/debug_images.php
// Visit at: http://localhost/taskconnect/public/debug_images.php
// DELETE this file after debugging!
// ============================================================

session_start();

// Paths relative to THIS file (public/)
$uploadDirRelative = __DIR__ . '/assets/uploads/jobs/';
$uploadDirExists   = is_dir($uploadDirRelative);
$uploadDirWritable = $uploadDirExists && is_writable($uploadDirRelative);

// Files in the folder
$files = [];
if ($uploadDirExists) {
    $files = array_values(array_diff(scandir($uploadDirRelative), ['.', '..']));
}

// What get_job_images.php would generate as a URL
// That file lives at: api/jobs/get_job_images.php  (two levels up from public)
// Simulating: dirname(dirname(dirname('/taskconnect/api/jobs/get_job_images.php')))
$simulatedScriptName = str_replace(
    realpath($_SERVER['DOCUMENT_ROOT']),
    '',
    realpath(__DIR__ . '/../api/jobs/get_job_images.php')
);
$simulatedScriptName = str_replace('\\', '/', $simulatedScriptName);
$simulatedBase       = dirname(dirname(dirname($simulatedScriptName)));
$simulatedUploadsUrl = rtrim($simulatedBase, '/') . '/public/assets/uploads/jobs/';

// DB check
require_once '../config/database.php';
$conn     = getDBConnection();
$tableExists = $conn->query("SHOW TABLES LIKE 'job_images'")->num_rows > 0;
$imageRows   = [];
if ($tableExists) {
    $result = $conn->query("SELECT id, job_id, filename FROM job_images ORDER BY id DESC LIMIT 10");
    while ($r = $result->fetch_assoc()) $imageRows[] = $r;
}
$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
<title>Image Debug - TaskConnect</title>
<style>
body{font-family:monospace;padding:2rem;background:#f9fafb;color:#1a1a1a;}
h2{color:#1e3a5f;margin-bottom:.5rem;}
.card{background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:1.25rem;margin-bottom:1.25rem;}
.ok{color:#166534;font-weight:700;}
.fail{color:#991b1b;font-weight:700;}
.warn{color:#92400e;font-weight:700;}
table{width:100%;border-collapse:collapse;}
th,td{text-align:left;padding:.5rem .75rem;border-bottom:1px solid #f3f4f6;font-size:.875rem;}
th{background:#f9fafb;font-weight:700;}
img.preview{width:80px;height:80px;object-fit:cover;border-radius:6px;border:1px solid #e5e7eb;}
</style>
</head>
<body>

<h1>🔍 TaskConnect — Image Upload Debugger</h1>

<div class="card">
<h2>Upload Directory</h2>
<table>
<tr><th>Property</th><th>Value</th></tr>
<tr><td>Absolute path</td><td><?= htmlspecialchars($uploadDirRelative) ?></td></tr>
<tr><td>Directory exists?</td><td class="<?= $uploadDirExists?'ok':'fail' ?>"><?= $uploadDirExists?'YES ✓':'NO ✗ — create this folder!' ?></td></tr>
<tr><td>Writable?</td><td class="<?= $uploadDirWritable?'ok':'fail' ?>"><?= $uploadDirWritable?'YES ✓':'NO ✗ — chmod 755 or give Apache write access' ?></td></tr>
<tr><td>Files in folder</td><td><?= count($files) ?></td></tr>
</table>
</div>

<div class="card">
<h2>URL Generation (what get_job_images.php returns)</h2>
<table>
<tr><th>Property</th><th>Value</th></tr>
<tr><td>SCRIPT_NAME simulation</td><td><?= htmlspecialchars($simulatedScriptName) ?></td></tr>
<tr><td>Generated uploads URL</td><td><?= htmlspecialchars($simulatedUploadsUrl) ?></td></tr>
<tr><td>Example full URL</td><td><?= htmlspecialchars($simulatedUploadsUrl) ?>example.jpg</td></tr>
</table>
</div>

<div class="card">
<h2>Database — job_images table</h2>
<table>
<tr><th>Property</th><th>Value</th></tr>
<tr><td>Table exists?</td><td class="<?= $tableExists?'ok':'fail' ?>"><?= $tableExists?'YES ✓':'NO ✗ — run job_images_migration.sql in phpMyAdmin' ?></td></tr>
<tr><td>Rows found</td><td><?= count($imageRows) ?></td></tr>
</table>
<?php if ($imageRows): ?>
<br>
<table>
<tr><th>id</th><th>job_id</th><th>filename</th><th>File on disk?</th><th>Preview</th></tr>
<?php foreach ($imageRows as $row):
    $filePath = $uploadDirRelative . $row['filename'];
    $fileUrl  = 'assets/uploads/jobs/' . $row['filename'];
    $onDisk   = file_exists($filePath);
?>
<tr>
    <td><?= $row['id'] ?></td>
    <td><?= $row['job_id'] ?></td>
    <td><?= htmlspecialchars($row['filename']) ?></td>
    <td class="<?= $onDisk?'ok':'fail' ?>"><?= $onDisk?'YES ✓':'NO ✗ — file missing!' ?></td>
    <td><?= $onDisk?"<img class='preview' src='$fileUrl'>":"—" ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
</div>

<div class="card">
<h2>Files on disk</h2>
<?php if (!$files): ?>
<p class="warn">No files found in upload directory.</p>
<?php else: ?>
<div style="display:flex;flex-wrap:wrap;gap:8px;">
<?php foreach ($files as $f):
    $url = 'assets/uploads/jobs/' . $f;
?>
<div style="text-align:center;">
    <img class="preview" src="<?= htmlspecialchars($url) ?>" onerror="this.style.opacity=.3;this.title='Cannot load'">
    <div style="font-size:.6875rem;color:#6b7280;margin-top:4px;max-width:80px;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($f) ?></div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>

<p style="color:#9ca3af;font-size:.8125rem;">⚠ Delete this file after debugging: <strong>public/debug_images.php</strong></p>
</body>
</html>