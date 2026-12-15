
window.chatbot = function chatbot(config = {}) {
    return {
        open: false,
        message: '',
        typing: false,

        endpoint: config.endpoint || '/api/chatbot',
        csrfToken: config.csrfToken ||
            document.querySelector('meta[name="csrf-token"]')
                ?.getAttribute('content') || '',

        getMessagesContainer() {
            return this.$el?.querySelector('[data-chat-messages]')
                || document.querySelector('[data-chat-messages]');
        },

        sendMessage(value = null) {
            const trimmed = (
                typeof value === 'string' ? value : this.message
            ).trim();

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
                    const data = await res.json()
                        .catch(() => ({}));

                    if (!res.ok) {
                        const error = new Error(
                            data.message || `Request failed (${res.status})`
                        );
                        error.status = res.status;
                        throw error;
                    }

                    return data;
                })
                .then((data) => {
                    this.hideTyping();

                    this.appendMessage(
                        data.reply ?? 'No reply received.',
                        'bot'
                    );

                    if (Array.isArray(data.actions)) {
                        this.appendActions(data.actions);
                    }

                    if (Array.isArray(data.quick_replies)) {
                        this.appendQuickReplies(data.quick_replies);
                    }
                })
                .catch((err) => {
                    this.hideTyping();

                    const userMessage = err.status === 429
                        ? err.message
                        : 'The assistant is temporarily unavailable. Please try again shortly.';

                    this.appendMessage(userMessage, 'bot');

                    if (err.status !== 429) {
                        console.error('QFlow chatbot error:', err);
                    }
                });
        },

        showTyping() {
            this.typing = true;

            const container = this.getMessagesContainer();
            if (!container) return;

            const element = document.createElement('div');
            element.dataset.chatTyping = 'true';
            element.className =
                'bg-gray-200 text-gray-600 italic ' +
                'p-2 rounded-lg text-xs w-fit';

            element.textContent = 'Typing...';
            container.appendChild(element);
            this.scrollToBottom();
        },

        hideTyping() {
            this.typing = false;

            this.getMessagesContainer()
                ?.querySelector('[data-chat-typing]')
                ?.remove();
        },

        appendMessage(text, type) {
            const container = this.getMessagesContainer();
            if (!container) return;

            const isUser = type === 'user';

            const row = document.createElement('div');
            row.className = isUser
                ? 'flex justify-end'
                : 'flex justify-start';

            const bubble = document.createElement('div');

            bubble.className = isUser
                ? 'bg-blue-600 text-white px-3 py-2 ' +
                  'rounded-2xl rounded-tr-sm text-sm ' +
                  'max-w-[90%] break-words shadow-sm whitespace-pre-line'
                : 'bg-gray-200 text-gray-800 px-3 py-2 ' +
                  'rounded-2xl rounded-tl-sm text-sm ' +
                  'max-w-[90%] break-words whitespace-pre-line';

            bubble.textContent = text;

            row.appendChild(bubble);
            container.appendChild(row);

            this.scrollToBottom();
        },

        appendActions(actions) {
            const container = this.getMessagesContainer();
            if (!container) return;

            const wrapper = document.createElement('div');
            wrapper.className = 'flex flex-wrap gap-2';

            actions.forEach((action) => {
                if (!action.url) return;

                const link = document.createElement('a');
                link.href = action.url;
                link.textContent = action.label || 'Open page';

                link.className =
                    'inline-flex items-center justify-center ' +
                    'min-h-11 px-3 py-2 rounded-lg ' +
                    'border border-blue-600 bg-white ' +
                    'text-blue-700 text-xs font-medium ' +
                    'hover:bg-blue-50 transition';

                wrapper.appendChild(link);
            });

            if (wrapper.children.length > 0) {
                container.appendChild(wrapper);
                this.scrollToBottom();
            }
        },

        appendQuickReplies(replies) {
            const container = this.getMessagesContainer();
            if (!container || replies.length === 0) return;

            // Remove old quick replies so only the latest menu
            // remains interactive.
            container.querySelectorAll(
                '[data-chat-quick-replies]'
            ).forEach((element) => element.remove());

            const wrapper = document.createElement('div');
            wrapper.dataset.chatQuickReplies = 'true';
            wrapper.className = 'flex flex-wrap gap-2';

            replies.forEach((reply) => {
                if (!reply.message) return;

                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = reply.label || 'Ask';

                button.className =
                    'min-h-11 px-3 py-2 rounded-lg ' +
                    'border border-blue-500 bg-white ' +
                    'text-blue-700 text-xs font-medium ' +
                    'hover:bg-blue-50 transition';

                button.addEventListener('click', () => {
                    if (this.typing) return;
                    this.sendMessage(reply.message);
                });

                wrapper.appendChild(button);
            });

            if (wrapper.children.length > 0) {
                container.appendChild(wrapper);
                this.scrollToBottom();
            }
        },

        scrollToBottom() {
            const container = this.getMessagesContainer();

            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        },
    };
};