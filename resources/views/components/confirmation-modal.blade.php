<div
    id="qflow-confirm-modal"
    class="fixed inset-0 z-[200] hidden items-center justify-center bg-slate-950/60 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="qflow-confirm-title"
    aria-describedby="qflow-confirm-message"
    aria-hidden="true"
>
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200 sm:p-7">
        <div id="qflow-confirm-icon" class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-700">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 9v4" />
                <path d="M12 17h.01" />
                <path d="M10.3 3.9 1.8 18.2A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z" />
            </svg>
        </div>

        <h3 id="qflow-confirm-title" class="text-center text-lg font-bold text-slate-900">
            Please confirm
        </h3>
        <p id="qflow-confirm-message" class="mt-2 text-center text-sm leading-6 text-slate-600">
            Are you sure you want to continue?
        </p>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button
                type="button"
                id="qflow-confirm-cancel"
                class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
            >
                Go Back
            </button>
            <button
                type="button"
                id="qflow-confirm-accept"
                class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
            >
                Confirm
            </button>
        </div>
    </div>
</div>
