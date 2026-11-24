window.chatbot = function chatbot(config = {}) {
    return {
        open: false,
        message: '',
        typing: false,
        endpoint: config.endpoint || '/api/chatbot',
        csrfToken: config.csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',

        getMessagesContainer() {
            return this.$el?.querySelector('[data-chat-messages]') || document.querySelector('[data-chat-messages]');
        },

        sendMessage() {
            const trimmed = this.message.trim();
            if (!trimmed || this.typing) return;

            this.appendMessage(trimmed, 'user');
            this.message = '';
            this.showTyping();

            fetch(this.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: JSON.stringify({ message: trimmed }),
            })
                .then(async (res) => {
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        throw new Error(data.message || `Request failed (${res.status})`);
                    }
                    return data;
                })
                .then((data) => {
                    this.hideTyping();
                    this.appendMessage(data.reply ?? 'No reply received.', 'bot');

                    if (!data.matched && Array.isArray(data.fallback) && data.fallback.length > 0) {
                        this.appendButtons(data.fallback);
                    }
                })
                .catch((err) => {
                    this.hideTyping();
                    this.appendMessage(`Couldn't reach assistant (${err.message}).`, 'bot');
                });
        },

        showTyping() {
            this.typing = true;
            const msgDiv = this.getMessagesContainer();
            if (!msgDiv || msgDiv.querySelector('[data-chat-typing]')) return;

            const typingEl = document.createElement('div');
            typingEl.setAttribute('data-chat-typing', 'true');
            typingEl.className = 'bg-gray-200 text-gray-600 italic p-2 rounded-lg text-xs w-fit';
            typingEl.innerText = 'Typing...';
            msgDiv.appendChild(typingEl);
            msgDiv.scrollTop = msgDiv.scrollHeight;
        },

        hideTyping() {
            this.typing = false;
            const msgDiv = this.getMessagesContainer();
            msgDiv?.querySelector('[data-chat-typing]')?.remove();
        },

        appendMessage(text, type) {
            const msgDiv = this.getMessagesContainer();
            if (!msgDiv) return;

            const isUser = type === 'user';

            const row = document.createElement('div');
            row.className = isUser
                ? 'flex justify-end'
                : 'flex justify-start';

            const bubble = document.createElement('div');
            bubble.className = isUser
                ? 'bg-blue-600 text-white px-3 py-2 rounded-2xl rounded-tr-sm text-sm max-w-[80%] break-words shadow-sm'
                : 'bg-gray-200 text-gray-800 px-3 py-2 rounded-2xl rounded-tl-sm text-sm max-w-[80%] break-words';
            bubble.innerText = text;

            row.appendChild(bubble);
            msgDiv.appendChild(row);
            msgDiv.scrollTop = msgDiv.scrollHeight;
        },

        appendButtons(buttons) {
            const msgDiv = this.getMessagesContainer();
            if (!msgDiv) return;

            const btnContainer = document.createElement('div');
            btnContainer.className = 'flex flex-col gap-2 mt-2';

            buttons.forEach((btn) => {
                const a = document.createElement('a');
                a.href = btn.action || '#';
                a.innerText = btn.label || 'Action';
                a.className = 'bg-white border border-blue-500 text-blue-600 text-xs px-3 py-1.5 rounded hover:bg-blue-50 text-center transition';
                btnContainer.appendChild(a);
            });

            msgDiv.appendChild(btnContainer);
            msgDiv.scrollTop = msgDiv.scrollHeight;
        },
    };
};