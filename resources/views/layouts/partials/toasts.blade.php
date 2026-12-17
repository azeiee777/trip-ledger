{{-- Result of the last action. Success fades by itself, problems stay until dismissed. --}}
<div class="no-print pointer-events-none fixed inset-x-4 bottom-[96px] z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end lg:bottom-8 lg:right-8" role="status" aria-live="polite">
    @foreach(['success' => ['circle-check', 'text-[#4FE3A1]'], 'error' => ['circle-alert', 'text-[#FF9A9D]']] as $type => [$icon, $tone])
        @if(session($type))
            <div x-data="{ show: true }" x-show="show" x-transition:leave="transition duration-300 ease-glide" x-transition:leave-end="translate-y-4 opacity-0"
                 class="toast pointer-events-auto relative flex w-full max-w-sm items-start gap-3 overflow-hidden rounded-[18px] bg-navy-900 py-3.5 pl-4 pr-2 text-white shadow-pop">
                <x-ui.icon :name="$icon" :size="20" :class="$tone" />
                <p class="min-w-0 flex-1">{{ session($type) }}</p>
                <button type="button" class="btn btn-icon btn-sm -my-1.5 text-white/60 hover:bg-white/10 hover:text-white" @click="show = false" aria-label="Dismiss"><x-ui.icon name="x" :size="16" /></button>
                @if($type === 'success')<span class="toast-time absolute inset-x-0 bottom-0 h-[3px] bg-[#4FE3A1]" aria-hidden="true" @animationend="show = false"></span>@endif
            </div>
        @endif
    @endforeach
</div>
