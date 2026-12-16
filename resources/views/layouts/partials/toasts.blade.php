{{-- Result of the last action. Success fades by itself, problems stay until dismissed. --}}
<div class="no-print pointer-events-none fixed inset-x-4 bottom-[76px] z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end lg:bottom-6" role="status" aria-live="polite">
    @foreach(['success' => ['circle-check', 'text-success-500'], 'error' => ['circle-alert', 'text-danger-500']] as $type => [$icon, $tone])
        @if(session($type))
            <div x-data="{ show: true, timer: null, start() { if ('{{ $type }}' === 'success') this.timer = setTimeout(() => this.show = false, 5000) } }" x-init="start()"
                 x-show="show" x-transition.opacity @mouseenter="clearTimeout(timer)" @mouseleave="start()"
                 class="pointer-events-auto flex w-full max-w-sm animate-toast-in items-start gap-3 rounded-card border border-line bg-white py-3 pl-4 pr-2 shadow-pop">
                <x-ui.icon :name="$icon" :class="'mt-px '.$tone" />
                <p class="min-w-0 flex-1 text-slate-800">{{ session($type) }}</p>
                <button type="button" class="btn btn-ghost btn-icon btn-sm -my-1" @click="show = false" aria-label="Dismiss"><x-ui.icon name="x" :size="16" /></button>
            </div>
        @endif
    @endforeach
</div>
