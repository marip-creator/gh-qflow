    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>QFlow Public Display</title>
        @vite(['resources/css/app.css'])
        <style>
            body {
                background-color: #0f172a;
                color: #ffffff;
                font-family: sans-serif;
                margin: 0;
                padding: 1rem;
                overflow-x: hidden;
            }
            @media (min-width: 640px) {
                body { padding: 2rem; }
            }
            .display-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 1rem;
                text-align: center;
            }
            @media (min-width: 1024px) {
                .display-grid {
                    grid-template-columns: repeat(3, 1fr);
                    gap: 2rem;
                }
            }
            .column {
                background-color: #1e293b;
                padding: 1.25rem;
                border-radius: 1rem;
                min-width: 0;
            }
            @media (min-width: 640px) {
                .column { padding: 2rem; }
            }
            .title {
                font-size: 1.125rem;
                font-weight: bold;
                color: #94a3b8;
                text-transform: uppercase;
                letter-spacing: 2px;
                margin-bottom: 0.75rem;
            }
            @media (min-width: 640px) {
                .title {
                    font-size: 1.5rem;
                    margin-bottom: 1rem;
                }
            }
            .ticket-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 0.75rem;
                border-bottom: 1px solid #334155;
                padding: 0.875rem 0;
            }
            .ticket-row:last-child {
                border-bottom: none;
            }
            .window-num {
                font-size: 1rem;
                color: #cbd5e1;
            }
            @media (min-width: 640px) {
                .window-num { font-size: 1.25rem; }
            }
            .ticket-num {
                font-size: 1.875rem;
                font-family: monospace;
                font-weight: bold;
                color: #60a5fa;
                line-height: 1.1;
            }
            @media (min-width: 640px) {
                .ticket-num { font-size: 3rem; }
            }
            .release-section {
                margin-top: 1.25rem;
                background-color: #1e293b;
                padding: 1.25rem;
                border-radius: 1rem;
                text-align: center;
            }
            @media (min-width: 640px) {
                .release-section {
                    margin-top: 2rem;
                    padding: 2rem;
                }
            }
            .connection-lost {
                display: none;
                background: #ef4444;
                text-align: center;
                padding: 0.875rem 1rem;
                font-weight: bold;
                border-radius: 0.5rem;
                margin-bottom: 1rem;
                font-size: 0.875rem;
            }
        </style>
    </head>
    <body>

        <div id="connection-lost" class="connection-lost">⚠️ Connection Lost. Reconnecting...</div>

        <h1 class="title" style="text-align: center; font-size: 1.5rem; margin-bottom: 1.25rem;">QFlow Now Serving</h1>

        <div class="display-grid">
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
            <div id="release-list" class="flex flex-wrap justify-center gap-4 sm:gap-8">
                <p class="window-num">No tickets ready for release</p>
            </div>
        </div>

        <div style="text-align: center; color: #64748b; margin-top: 1.5rem; font-size: 0.875rem;">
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
                if (!tickets || tickets.length === 0) {
                    container.innerHTML = `<p class="window-num">${isRelease ? 'No tickets ready' : 'No active window'}</p>`;
                    return;
                }

                let html = '';
                tickets.forEach(t => {
                    const windowLabel = (t.window && t.window !== 'N/A') ? `Window ${t.window}` : 'N/A';

                     if (isRelease) {
                        html += `
                            <div class="ticket-row" style="min-width: 240px; gap: 1.5rem;">
                                <span class="window-num">${windowLabel}</span>
                                <span class="ticket-num" style="color: #4ade80;">${t.ticket}</span>
                            </div>
                        `;
                    } else {
                        html += `
                            <div class="ticket-row">
                                <span class="window-num">${windowLabel}</span>
                                <span class="ticket-num">${t.ticket}</span>
                            </div>
                        `;
                    }
                });
                container.innerHTML = html;
            }

            setInterval(updateDisplay, 4000);
            updateDisplay();
        </script>
    </body>
    </html>