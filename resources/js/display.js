/**
 * QFlow Public Display
 *
 * Displays currently serving tickets for:
 * - Records (Intake)
 * - Accounting
 * - Cashier
 * - Release / Pickup (Records windows)
 *
 * Automatically refreshes every 4 seconds.
 */

const DISPLAY_API_URL = '/api/now-serving';
const REFRESH_INTERVAL = 4000;

/**
 * Safely renders tickets into a display container.
 *
 * Expected ticket structure:
 * {
 *     window: 1,
 *     ticket: "A-007"
 * }
 */
function renderList(elementId, tickets, labelPrefix = 'Window') {
    const container = document.getElementById(elementId);

    if (!container) {
        return;
    }

    const list = Array.isArray(tickets) ? tickets : [];

    // Clear previous contents safely.
    container.replaceChildren();

    if (list.length === 0) {
        const empty = document.createElement('p');

        empty.className = 'empty-state';

        empty.textContent = 'No active tickets';

        container.appendChild(empty);

        return;
    }

    list.forEach((ticket) => {
        const row = document.createElement('div');
        row.className = 'ticket-row';

        const windowLabel = document.createElement('span');
        windowLabel.className = 'window-num';

        const windowNumber = ticket.window ?? 'N/A';

        windowLabel.textContent = `${labelPrefix} ${windowNumber}`;

        const ticketNumber = document.createElement('span');
        ticketNumber.className = 'ticket-num';

        ticketNumber.textContent = ticket.ticket ?? '---';

        row.appendChild(windowLabel);
        row.appendChild(ticketNumber);

        container.appendChild(row);
    });
}

/**
 * Retrieves the latest currently serving tickets
 * and updates the public display.
 */
async function updateDisplay() {
    const connectionBanner = document.getElementById('connection-lost');
    const timestampElement = document.getElementById('timestamp');

    try {
        const response = await fetch(DISPLAY_API_URL, {
            method: 'GET',
            cache: 'no-store',
            headers: {
                Accept: 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error(`Display request failed: HTTP ${response.status}`);
        }

        const data = await response.json();

        // Hide connection warning after a successful request.
        if (connectionBanner) {
            connectionBanner.hidden = true;
        }

        // Update last refreshed time.
        if (timestampElement) {
            timestampElement.textContent = data.timestamp ?? '--:--:--';
        }

        // Records — 10 shared windows for Intake and Release.
        renderList(
            'records-list',
            data.records,
            'Records Window'
        );

        // Accounting — 5 windows.
        renderList(
            'accounting-list',
            data.accounting,
            'Accounting Window'
        );

        // Cashier — 5 payment windows.
        renderList(
            'cashier-list',
            data.cashier,
            'Cashier Window'
        );

        // Release uses the same physical Records windows.
        renderList(
            'release-list',
            data.release,
            'Records Window'
        );

    } catch (error) {
        console.error('QFlow display update failed:', error);

        if (connectionBanner) {
            connectionBanner.hidden = false;
        }
    }
}

/**
 * Initialize display after the page has loaded.
 *
 * Uses recursive setTimeout instead of setInterval
 * to avoid overlapping requests when the network is slow.
 */
document.addEventListener('DOMContentLoaded', () => {

    const refreshDisplay = async () => {
        await updateDisplay();

        window.setTimeout(refreshDisplay, REFRESH_INTERVAL);
    };

    refreshDisplay();

});