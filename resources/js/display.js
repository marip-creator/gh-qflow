function renderList(elementId, tickets, isRelease = false) {
    const container = document.getElementById(elementId);
    if (!container) return;

    const list = Array.isArray(tickets) ? tickets : [];
    if (list.length === 0) {
        container.innerHTML = `<p class="window-num">${isRelease ? 'No tickets ready for release' : 'No active window'}</p>`;
        return;
    }

    let html = '';
    list.forEach((t) => {
        if (isRelease) {
            html += `<div class="release-ticket-num">${t.ticket ?? '---'}</div>`;
        } else {
            html += `
                <div class="ticket-row">
                    <span class="window-num">Window ${t.window ?? ''}</span>
                    <span class="ticket-num">${t.ticket ?? '---'}</span>
                </div>
            `;
        }
    });
    container.innerHTML = html;
}

async function updateDisplay() {
    const banner = document.getElementById('connection-lost');
    const timestampEl = document.getElementById('timestamp');

    try {
        const response = await fetch('/api/now-serving', { cache: 'no-store' });
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();

        if (banner) {
            banner.style.display = 'none';
        }
        if (timestampEl && data.timestamp) {
            timestampEl.innerText = data.timestamp;
        }

        renderList('records-list', data.records);
        renderList('accounting-list', data.accounting);
        renderList('cashier-list', data.cashier);
        renderList('release-list', data.release, true);
    } catch (err) {
        if (banner) {
            banner.style.display = 'block';
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    updateDisplay();
    setInterval(updateDisplay, 4000);
});