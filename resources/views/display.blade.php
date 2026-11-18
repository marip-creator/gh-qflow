<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QFlow Public Display</title>
    @vite(['resources/css/app.css'])
    <style>
        body { background-color: #0f172a; color: white; font-family: sans-serif; margin: 0; padding: 2rem; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; text-align: center; }
        .column { background-color: #1e293b; padding: 2rem; border-radius: 1rem; }
        .title { font-size: 1.5rem; font-weight: bold; color: #94a3b8; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 1rem; }
        .ticket-row { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #334155; padding: 1rem 0; }
        .window-num { font-size: 1.25rem; color: #cbd5e1; }
        .ticket-num { font-size: 3rem; font-family: monospace; font-weight: bold; color: #60a5fa; }
        .release-section { margin-top: 2rem; background-color: #1e293b; padding: 2rem; border-radius: 1rem; text-align: center; }
        .connection-lost { display: none; background: #ef4444; text-align: center; padding: 1rem; font-weight: bold; border-radius: 0.5rem; margin-bottom: 1rem; }
    </style>
</head>
<body>

    <div id="connection-lost" class="connection-lost">⚠️ Connection Lost. Reconnecting...</div>

    <h1 class="title" style="text-align: center; font-size: 2rem; margin-bottom: 2rem;">QFlow Now Serving</h1>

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
        <div id="release-list" class="flex justify-center gap-8">
            <p class="window-num">No tickets ready for release</p>
        </div>
    </div>

    <div style="text-align: center; color: #64748b; margin-top: 2rem; font-size: 0.875rem;">
        Last Updated: <span id="timestamp">--:--:--</span>
    </div>

    <script>
        function updateDisplay() {
            fetch('/api/now-serving')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('connection-lost').style.display = 'none';
                    document.getElementById('timestamp').innerText = data.timestamp;

                    renderList('records-list', data.records);
                    renderList('accounting-list', data.accounting);
                    renderList('cashier-list', data.cashier);
                    renderList('release-list', data.release, true);
                })
                .catch(err => {
                    document.getElementById('connection-lost').style.display = 'block';
                });
        }

        function renderList(elementId, tickets, isRelease = false) {
            const container = document.getElementById(elementId);
            if (tickets.length === 0) {
                container.innerHTML = `<p class="window-num">${isRelease ? 'No tickets ready' : 'No active window'}</p>`;
                return;
            }

            let html = '';
            tickets.forEach(t => {
                if (isRelease) {
                    // Release tickets are grouped differently
                    html += `<div class="ticket-num">${t.ticket}</div>`;
                } else {
                    // Station tickets show window numbers
                    html += `
                        <div class="ticket-row">
                            <span class="window-num">Window ${t.window}</span>
                            <span class="ticket-num">${t.ticket}</span>
                        </div>
                    `;
                }
            });
            container.innerHTML = html;
        }

        // Poll every 4 seconds
        setInterval(updateDisplay, 4000);
        updateDisplay(); // Run immediately on load
    </script>
</body>
</html>