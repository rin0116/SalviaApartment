<?php
require_once __DIR__ . '/config/bootstrap.php';
Auth::requireRole(['owner', 'admin', 'staff'], 'login.php');
http_response_code(410);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Endpoint Retired</title>
<link rel="stylesheet" href="css/style.css"></head>
<body style="font-family:Arial,sans-serif;background:#f4f8fc;color:#1f2937;padding:40px;">
<div style="max-width:720px;margin:0 auto;background:#fff;border-radius:12px;padding:24px;box-shadow:0 8px 24px rgba(0,0,0,.08);">
<h1 style="color:#1565c0;margin-top:0;">Endpoint Retired</h1>
<p>This legacy complaint endpoint is disabled and was not wired into the current application flow. Use the maintenance request module for service issues.</p>
</div></body></html>
