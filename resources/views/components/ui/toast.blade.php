<div
    x-data="{
        toasts: [],
        add(detail) {
            const id = Date.now() + Math.random();
            const variant = detail.variant || 'info';
            const message = detail.message || detail.text || '';
            if (!message) return;
            this.toasts.push({ id, message, variant });
            setTimeout(() => this.remove(id), detail.duration || 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:toast.window="add($event.detail)"
    x-init="
        @if (session()->has('success'))
            add({ message: @js(session('success')), variant: 'success' });
        @endif
        @if (session()->has('error'))
            add({ message: @js(session('error')), variant: 'error' });
        @endif
        @if (session()->has('warning'))
            add({ message: @js(session('warning')), variant: 'warning' });
        @endif
        @if (session()->has('info'))
            add({ message: @js(session('info')), variant: 'info' });
        @endif
        @if ($errors->any())
            add({ message: 'Por favor, verifique os erros no formulário.', variant: 'error' });
        @endif
    "
    class="toast toast-top toast-center sm:toast-end z-50 w-full max-w-sm px-4 pointer-events-none"
    aria-live="polite"
    aria-atomic="true"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            role="status"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
            class="alert shadow-lg pointer-events-auto text-sm font-medium border"
            :class="{
                'alert-success border-success/30': toast.variant === 'success',
                'alert-error border-error/30': toast.variant === 'error' || toast.variant === 'danger',
                'alert-warning border-warning/30': toast.variant === 'warning',
                'alert-info border-info/30': toast.variant === 'info',
            }"
        >
            <span class="flex-1 text-left" x-text="toast.message"></span>
            <button
                type="button"
                @click="remove(toast.id)"
                class="btn btn-ghost btn-xs btn-circle"
                aria-label="Fechar notificação"
            >
                <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
            </button>
        </div>
    </template>
</div>
