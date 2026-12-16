{{-- Illustration built from the real ledger styles; clearly labelled as an example --}}
@php $rows = [['Meera', 8400, 100], ['Kabir', 1150, 14], ['Tara', -3200, 38], ['Dev', -6350, 76]]; @endphp
<figure {{ $attributes->class('rounded-card border border-line bg-white text-left shadow-pop') }}>
    <figcaption class="flex items-center justify-between border-b border-line-soft px-5 py-3.5">
        <span class="font-semibold text-slate-900">Who stands where</span>
        <span class="badge badge-neutral">Example</span>
    </figcaption>
    <ul class="px-5 py-2">
        @foreach($rows as [$name, $net, $width])
            <li class="grid grid-cols-[minmax(0,1fr)_110px_auto] items-center gap-4 py-2.5">
                <span class="flex items-center gap-2.5 font-medium text-slate-900"><x-ui.avatar :name="$name" :size="28" />{{ $name }}</span>
                <span class="balance-axis"><span class="{{ $net > 0 ? 'balance-up' : 'balance-down' }}" style="width:{{ $width / 2 }}%"></span></span>
                <x-ui.money :value="$net" signed tone class="tnum w-24 text-right font-medium" />
            </li>
        @endforeach
    </ul>
    <p class="border-t border-line-soft px-5 py-3.5 text-[13px] text-slate-500">Three payments settle all four people.</p>
</figure>
