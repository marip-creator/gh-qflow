<div
    x-data="chatbot({
        endpoint: '{{ route('api.chatbot') }}',
        csrfToken: '{{ csrf_token() }}'
    })"
    class="fixed bottom-5 right-5 z-50"
>
    <!-- Chat Button -->
    <button
        type="button"
        @click="open = !open"
        x-show="!open"
        class="bg-blue-600 text-white rounded-full p-4 shadow-lg hover:bg-blue-700 transition"
    >
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path>
        </svg>
    </button>

    <!-- Chat Window -->
    <div
        x-show="open"
        x-cloak
        class="bg-white w-80 h-96 rounded-xl shadow-2xl flex flex-col border border-gray-200 overflow-hidden"
        x-transition
    >
        <!-- Header -->
        <div class="bg-blue-600 text-white p-3 flex justify-between items-center">
            <span class="font-bold">QFlow Assistant</span>
            <button type="button" @click="open = false" class="text-white hover:text-gray-200 text-lg leading-none">&times;</button>
        </div>

        <!-- Messages -->
        <div class="flex-1 p-3 overflow-y-auto space-y-3 bg-gray-50" data-chat-messages>
            <div class="bg-gray-200 text-gray-800 p-2 rounded-lg text-sm w-3/4">
                Hi! How can I help you today?
            </div>
        </div>

        <!-- Input -->
        <div class="p-2 border-t bg-white">
            <form @submit.prevent="sendMessage" class="flex gap-2">
                <input
                    type="text"
                    x-model="message"
                    placeholder="Type a message..."
                    class="flex-1 border rounded-lg px-3 py-1 text-sm focus:outline-none focus:border-blue-500"
                >
                <button
                    type="submit"
                    :disabled="typing"
                    class="bg-blue-600 text-white px-3 py-1 rounded-lg text-sm disabled:opacity-50"
                >
                    Send
                </button>
            </form>
        </div>
    </div>
</div>