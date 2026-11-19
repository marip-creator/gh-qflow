document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    // Helper function for AJAX queue action submissions
    window.submitQueueAction = async function(formElement) {
        event.preventDefault();

        const formData = new FormData(formElement);
        const url = formElement.action;
        const method = formElement.method || 'POST';

        try {
            const response = await fetch(url, {
                method: method,
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });

            if (response.ok) {
                // Smooth reload or DOM fragment refresh upon success
                window.location.reload();
            } else {
                const data = await response.json();
                alert(data.message || 'An error occurred while processing the queue action.');
            }
        } catch (error) {
            console.error('Queue action error:', error);
            // Fallback to standard form submission if fetch fails
            formElement.submit();
        }
    };
});