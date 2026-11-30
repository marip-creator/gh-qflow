<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>QFlow Public Display</title>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/display.js'])
    <style>
        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            padding: clamp(0.75rem, 2.5vw, 2rem);
            overflow-x: hidden;
            background: #0f172a;
            color: #fff;
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        }

        .display-shell {
            width: min(100%, 1600px);
            margin: 0 auto;
        }

        .page-title {
            margin: 0 0 clamp(1rem, 3vw, 2rem);
            color: #fff;
            font-size: clamp(1.5rem, 3vw, 2.5rem);
            font-weight: 800;
            letter-spacing: 0.04em;
            text-align: center;
            text-transform: uppercase;
        }

        .display-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
        }

        .column, .release-section, .directory-section {
            min-width: 0;
            padding: clamp(1rem, 2vw, 2rem);
            border: 1px solid #334155;
            border-radius: 1rem;
            background: #1e293b;
        }

        .column-title, .section-title {
            margin: 0 0 0.75rem;
            color: #cbd5e1;
            font-size: clamp(1rem, 1.8vw, 1.5rem);
            font-weight: 800;
            letter-spacing: 0.08em;
            text-align: center;
            text-transform: uppercase;
        }

        .ticket-list {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.5rem;
        }

        .ticket-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: 0.5rem;
            min-width: 0;
            padding: 0.85rem 0;
            border-bottom: 1px solid #334155;
        }

        .ticket-row:last-child { border-bottom: 0; }

        .window-num {
            min-width: 0;
            color: #cbd5e1;
            font-size: clamp(0.8rem, 1.3vw, 1.2rem);
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .ticket-num {
            color: #60a5fa;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: clamp(1.5rem, 3vw, 3.5rem);
            font-weight: 900;
            line-height: 1.05;
            white-space: nowrap;
        }

        .release-section { margin-top: 1rem; }
        .release-section .section-title { color: #4ade80; }
        .release-section .ticket-num { color: #4ade80; }

        .empty-state {
            margin: 0;
            padding: 1.5rem 0.5rem;
            color: #94a3b8;
            font-size: 0.9rem;
            font-style: italic;
            text-align: center;
        }

        .connection-lost {
            margin-bottom: 1rem;
            padding: 0.8rem 1rem;
            border-radius: 0.75rem;
            background: #b91c1c;
            color: #fff;
            font-size: 0.9rem;
            font-weight: 700;
            text-align: center;
        }

        .connection-lost[hidden] { display: none; }

        .directory-section { margin-top: 1rem; }
        .directory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr));
            gap: 0.75rem;
            margin-top: 0.75rem;
        }

        .directory-card {
            min-width: 0;
            padding: 1rem;
            border: 1px solid #334155;
            border-radius: 0.75rem;
            background: #0f172a;
        }

        .directory-label { margin-bottom: 0.3rem; font-weight: 800; }
        .directory-desc { color: #94a3b8; font-size: 0.8rem; line-height: 1.45; }

        .last-updated {
            margin-top: 1.25rem;
            color: #94a3b8;
            font-size: 0.8rem;
            text-align: center;
        }

        @media (min-width: 640px) {
            .display-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (min-width: 1100px) {
            .display-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 420px) {
            .ticket-row { grid-template-columns: minmax(0, 1fr); gap: 0.35rem; }
            .ticket-num { font-size: clamp(1.75rem, 10vw, 2.5rem); }
            .window-num { font-size: 0.85rem; }
        }
    </style>
</head>
<body>
    <main class="display-shell">
        <div id="connection-lost" class="connection-lost" role="alert" hidden>
            Connection lost. Reconnecting…
        </div>

        <h1 class="page-title">QFlow Now Serving</h1>

        <div class="display-grid">
            <section class="column" aria-labelledby="records-title">
                <h2 id="records-title" class="column-title">Records</h2>
                <div id="records-list" class="ticket-list">
                    <p class="empty-state">Loading current tickets…</p>
                </div>
            </section>

            <section class="column" aria-labelledby="accounting-title">
                <h2 id="accounting-title" class="column-title">Accounting</h2>
                <div id="accounting-list" class="ticket-list">
                    <p class="empty-state">Loading current tickets…</p>
                </div>
            </section>

            <section class="column" aria-labelledby="cashier-title">
                <h2 id="cashier-title" class="column-title">Cashier</h2>
                <div id="cashier-list" class="ticket-list">
                    <p class="empty-state">Loading current tickets…</p>
                </div>
            </section>
        </div>

        <section class="release-section" aria-labelledby="release-title">
            <h2 id="release-title" class="section-title">Release / Pickup — Records Counter</h2>
            <div id="release-list" class="ticket-list">
                <p class="empty-state">Loading release tickets…</p>
            </div>
        </section>

        <section class="directory-section" aria-label="Window Directory">
            <h2 class="section-title" style="font-size: 1rem; margin-bottom: 0.25rem;">Window Directory</h2>
            <div class="directory-grid">
                <div class="directory-card">
                    <div class="directory-label" style="color: #60a5fa;">Records — 10 Windows</div>
                    <div class="directory-desc">Document intake, verification, and release / pickup. Intake and Release share these windows.</div>
                </div>
                <div class="directory-card">
                    <div class="directory-label" style="color: #34d399;">Accounting — 5 Windows</div>
                    <div class="directory-desc">Assessment, fee computation, and account verification.</div>
                </div>
                <div class="directory-card">
                    <div class="directory-label" style="color: #a78bfa;">Cashier — 5 Windows</div>
                    <div class="directory-desc">Payment processing and payment confirmation.</div>
                </div>
            </div>
        </section>

        <div class="last-updated">
            Last Updated: <span id="timestamp">--:--:--</span>
        </div>
    </main>
</body>
</html>