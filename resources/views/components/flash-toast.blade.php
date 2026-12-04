@if (session('success'))
    <div id="hunar-flash-toast"
         role="status"
         aria-live="polite"
         class="fixed bottom-5 right-5 z-50 max-w-md w-[calc(100%-2.5rem)] sm:w-auto bg-slate-900 text-white rounded-xl shadow-2xl border border-slate-700/80 px-4 py-3.5 flex items-center gap-3 transition-all duration-300">
        <span class="w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
        <p class="text-sm font-medium text-slate-100 flex-1">{{ session('success') }}</p>

        <button type="button"
                id="hunar-flash-toast-close"
                aria-label="Close notification"
                class="text-slate-400 hover:text-white p-1 rounded-lg transition shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <script>
        (function () {
            const toast = document.getElementById('hunar-flash-toast');
            const closeBtn = document.getElementById('hunar-flash-toast-close');
            if (!toast) return;

            const dismiss = () => {
                toast.classList.add('opacity-0', 'translate-y-2');
                setTimeout(() => toast.remove(), 300);
            };

            const timer = setTimeout(dismiss, 4000);
            closeBtn?.addEventListener('click', () => {
                clearTimeout(timer);
                dismiss();
            });
        })();
    </script>
@endif
