<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobConnect - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        :root {
            --primary-color: #3355e0;
            --secondary-color: #2745b8;
            --ad-text: #1f2937;
            --ad-muted: #6b7280;
            --ad-border: #e5e7eb;
            --ad-bg: #f6f7fb;
        }
        body { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; background: var(--ad-bg); color: var(--ad-text); }

        /* Layout */
        .ad-app { display: flex; min-height: 100vh; }
        .ad-side { width: 250px; flex-shrink: 0; background: #fff; border-right: 1px solid var(--ad-border); padding: 22px 16px; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh; overflow-y: auto; }
        .ad-main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .ad-top { background: #fff; border-bottom: 1px solid var(--ad-border); padding: 14px 24px; display: flex; align-items: center; gap: 12px; }
        .ad-content { flex: 1; }

        /* Sidebar */
        .ad-brand { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 1.25rem; color: var(--ad-text); text-decoration: none; margin-bottom: 18px; }
        .ad-logo { width: 34px; height: 34px; border-radius: 9px; background: var(--primary-color); color: #fff; display: flex; align-items: center; justify-content: center; font-size: .95rem; }
        .ad-who { background: #f6f7fb; border-radius: 10px; padding: 10px 14px; margin-bottom: 18px; }
        .ad-who small { display: block; font-size: .65rem; letter-spacing: .04em; text-transform: uppercase; color: var(--ad-muted); }
        .ad-who strong { font-size: .88rem; }
        .ad-label { font-size: .68rem; letter-spacing: .05em; text-transform: uppercase; color: var(--ad-muted); margin: 14px 12px 6px; }
        .ad-link { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 9px; color: #4b5563; text-decoration: none; font-size: .9rem; margin-bottom: 2px; }
        .ad-link i { width: 18px; text-align: center; }
        .ad-link:hover { background: #f3f4f8; color: var(--ad-text); }
        .ad-link.active { background: #eaeefc; color: var(--primary-color); font-weight: 600; }
        .ad-foot { margin-top: auto; padding-top: 20px; font-size: .85rem; }
        .ad-foot button { background: none; border: 0; padding: 6px 0; color: var(--ad-muted); }

        /* Top bar */
        .ad-crumb { font-size: .85rem; color: var(--ad-muted); }
        .ad-crumb b { color: var(--ad-text); font-weight: 500; }
        .ad-avatar { width: 34px; height: 34px; border-radius: 50%; background: #e0e7ff; color: var(--primary-color); font-weight: 600; font-size: .78rem; display: flex; align-items: center; justify-content: center; }
        #sidebarToggle { display: none; }

        /* Shared look for existing admin pages */
        .card, .dashboard-card { border: 1px solid var(--ad-border) !important; border-radius: 12px; box-shadow: none; }
        .dashboard-card:hover { transform: none; box-shadow: none; }
        .admin-table { background: #fff; border-radius: 12px; border: 1px solid var(--ad-border); overflow: hidden; box-shadow: none; }
        .admin-table th, .table thead th { background: #f8f9fb; color: var(--ad-muted); font-weight: 600; font-size: .78rem; }
        .btn-primary { background: var(--primary-color); border-color: var(--primary-color); font-weight: 500; }
        .btn-primary:hover { background: var(--secondary-color); border-color: var(--secondary-color); }
        .btn-outline-primary { color: var(--primary-color); border-color: var(--primary-color); }
        .btn-outline-primary:hover { background: var(--primary-color); border-color: var(--primary-color); }
        .status-badge { padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 500; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-approved, .badge-open { background: #e7f8f1; color: #047857; }
        .badge-declined, .badge-closed { background: #fee2e2; color: #991b1b; }

        @media (max-width: 991px) {
            .ad-side { position: fixed; z-index: 1040; left: -260px; transition: left .25s; }
            .ad-side.open { left: 0; box-shadow: 0 0 30px rgba(0,0,0,.2); }
            #sidebarToggle { display: inline-block; }
        }
    </style>
</head>
<body>
<div class="ad-app">