<div
    x-data="chatbot({
        endpoint: '{{ route('api.chatbot') }}',
        csrfToken: '{{ csrf_token() }}'
    })"
    class="fixed bottom-5 right-5 z-50"
>
    <!-- Floating chatbot button -->
    <button
        type="button"
        @click="open = true"
        x-show="!open"
        aria-label="Open QFlow Assistant"
        class="bg-blue-600 text-white rounded-full p-4
               shadow-lg hover:bg-blue-700 transition"
    >
        <svg class="w-6 h-6" fill="none"
             stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  stroke-width="2"
                  d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
        </svg>
    </button>

    <!-- Chat window -->
    <div
        x-show="open"
        x-cloak
        x-transition
        class="bg-white w-[min(22rem,calc(100vw-2.5rem))]
               h-[min(34rem,calc(100dvh-3rem))]
               rounded-xl shadow-2xl flex flex-col
               border border-gray-200 overflow-hidden"
    >
        <!-- Header -->
        <div class="bg-blue-600 text-white p-3
                    flex justify-between items-center">
            <span class="font-bold">QFlow Assistant</span>

            <button
                type="button"
                @click="open = false"
                aria-label="Close QFlow Assistant"
                class="min-w-11 min-h-11 text-white
                       hover:text-gray-200 text-xl"
            >
                &times;
            </button>
        </div>

        <!-- Conversation -->
        <div
            class="flex-1 min-h-0 p-3 overflow-y-auto
                   space-y-3 bg-gray-50"
            data-chat-messages
            aria-live="polite"
        >
            <div class="bg-gray-200 text-gray-800
                        p-3 rounded-lg text-sm">
                Hello! Welcome to QFlow Assistant.
                How may I help you today?
            </div>

            <!-- Initial quick-reply menu -->
            <div
                class="flex flex-wrap gap-2"
                data-chat-quick-replies
            >
                <button
                    type="button"
                    @click="sendMessage('Working Hours')"
                    :disabled="typing"
                    class="min-h-11 px-3 py-2 bg-white
                           border border-blue-500
                           text-blue-700 text-xs
                           rounded-lg hover:bg-blue-50
                           disabled:opacity-50"
                >
                    Working Hours
                </button>

                <button
                    type="button"
                    @click="sendMessage('Contact Staff')"
                    :disabled="typing"
                    class="min-h-11 px-3 py-2 bg-white
                           border border-blue-500
                           text-blue-700 text-xs
                           rounded-lg hover:bg-blue-50
                           disabled:opacity-50"
                >
                    Contact Staff
                </button>

                <button
                    type="button"
                    @click="sendMessage('How much is a TOR?')"
                    :disabled="typing"
                    class="min-h-11 px-3 py-2 bg-white
                           border border-blue-500
                           text-blue-700 text-xs
                           rounded-lg hover:bg-blue-50
                           disabled:opacity-50"
                >
                    TOR Fees
                </button>

                <button
                    type="button"
                    @click="sendMessage('I want to file a ticket')"
                    :disabled="typing"
                    class="min-h-11 px-3 py-2 bg-white
                           border border-blue-500
                           text-blue-700 text-xs
                           rounded-lg hover:bg-blue-50
                           disabled:opacity-50"
                >
                    File a Ticket
                </button>
            </div>
        </div>

        <!-- Message input -->
        <div class="p-3 border-t bg-white">
            <form
                @submit.prevent="sendMessage()"
                class="flex gap-2"
            >
                <input
                    type="text"
                    x-model="message"
                    maxlength="500"
                    placeholder="Type your question..."
                    aria-label="Chatbot message"
                    class="flex-1 min-w-0 border
                           border-gray-300 rounded-lg
                           px-3 py-2 text-sm
                           focus:outline-none
                           focus:border-blue-500"
                >

                <button
                    type="submit"
                    :disabled="typing || !message.trim()"
                    class="bg-blue-600 text-white
                           min-h-11 px-4 rounded-lg
                           text-sm hover:bg-blue-700
                           disabled:opacity-50"
                >
                    Send
                </button>
            </form>
            <p class="mt-2 text-[11px] leading-4 text-gray-500">
                Chat messages are logged for FAQ review. Please do not enter passwords or sensitive personal details.
                <a href="{{ route('privacy') }}" class="font-semibold text-blue-700 underline underline-offset-2">Privacy Notice</a>.
            </p>
        </div>
    </div>
</div>