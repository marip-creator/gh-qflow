<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QFlow Public Display</title>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/display.js'])
    <style>
        body { background-color: #0f172a; color: white; font-family: sans-serif; margin: 0; padding: 2rem; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; text-align: center; }
        .column { background-color: #1e293b; padding: 2rem; border-radius: 1rem; }
        .title { font-size: 1.5rem; font-weight: bold; color: #94a3b8; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 1rem; }
        .ticket-row { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #334155; padding: 1rem 0; gap: 1rem; }
        .window-num { font-size: 1.5rem; color: #cbd5e1; font-weight: 600; }
        .ticket-num { font-size: 5rem; line-height: 1; font-family: monospace; font-weight: bold; color: #60a5fa; }
        .release-section { margin-top: 2rem; background-color: #1e293b; padding: 2rem; border-radius: 1rem; text-align: center; }
        .release-ticket-num { font-size: 5.5rem; line-height: 1; font-family: monospace; font-weight: bold; color: #4ade80; }
        .connection-lost { display: none; background: #ef4444; color: #ffffff; text-align: center; padding: 1rem; font-weight: bold; font-size: 1.125rem; border-radius: 0.5rem; margin-bottom: 1rem; }
        .directory-section { margin-top: 2rem; background-color: #1e293b; padding: 1.5rem 2rem; border-radius: 1rem; border: 1px solid #334155; }
        .directory-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-top: 0.75rem; text-align: left; }
        .directory-card { background-color: #0f172a; padding: 1rem; border-radius: 0.75rem; border: 1px solid #334155; }
        .directory-label { font-weight: bold; font-size: 0.95rem; margin-bottom: 0.25rem; }
        .directory-desc { font-size: 0.85rem; color: #94a3b8; }
    </style>
</head>
<body class="bg-slate-900 text-white">

    <div id="connection-lost" class="connection-lost">Connection Lost — Reconnecting...</div>

    <h1 class="title" style="text-align: center; font-size: 2.25rem; margin-bottom: 2rem; color: #ffffff;">QFlow Now Serving</h1>

    <div class="grid">
        <!-- RECORDS -->
        <div class="column">
            <div class="title">Records</div>
            <div id="records-list"><p class="window-num">No active window</p></div>
        </div>

        <!-- ACCOUNTING -->
        <div class="column">
            <div class="title">Accounting</div>
            <div id="accounting-list"><p class="window-num">No active window</p></div>
        </div>

        <!-- CASHIER -->
        <div class="column">
            <div class="title">Cashier</div>
            <div id="cashier-list"><p class="window-num">No active window</p></div>
        </div>
    </div>

    <!-- RELEASE -->
    <div class="release-section">
        <div class="title" style="color: #4ade80;">Release / Pickup</div>
        <div id="release-list" style="display: flex; flex-wrap: wrap; justify-content: center; gap: 2.5rem;">
            <p class="window-num">No tickets ready for release</p>
        </div>
    </div>

    <!-- STATIC WINDOW DIRECTORY (BR-17) -->
    <section class="directory-section" aria-label="Window Directory">
        <div class="title" style="margin-bottom: 0.25rem; font-size: 1rem; color: #cbd5e1;">
            Window Directory (BR-17)
        </div>
        <div class="directory-grid">
            <div class="directory-card">
                <div class="directory-label" style="color: #60a5fa;">Records</div>
                <div class="directory-desc">Document requests, records intake, and verification windows.</div>
            </div>
            <div class="directory-card">
                <div class="directory-label" style="color: #fbbf24;">Accounting</div>
                <div class="directory-desc">Assessment, fee computation, and account clearance windows.</div>
            </div>
            <div class="directory-card">
                <div class="directory-label" style="color: #22d3ee;">Cashier</div>
                <div class="directory-desc">Payment processing and official receipt issuance windows.</div>
            </div>
            <div class="directory-card">
                <div class="directory-label" style="color: #4ade80;">Release</div>
                <div class="directory-desc">Claiming and release of processed documents and credentials.</div>
            </div>
        </div>
    </section>

    <div style="text-align: center; color: #64748b; margin-top: 2rem; font-size: 0.875rem;">
        Last Updated: <span id="timestamp">--:--:--</span>
    </div>
</body>
</html>