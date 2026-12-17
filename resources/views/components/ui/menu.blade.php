@props(['align' => 'right', 'width' => 'w-52'])
<div x-data="menu" class="relative" @keydown.escape.stop="close(true)" @click.outside="close()"
     @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)">
    <div x-ref="trigger" @click="toggle()">{{ $trigger }}</div>
    <div x-ref="panel" x-show="open" x-cloak x-transition:enter="menu-enter" x-transition:enter-start="menu-from" x-transition:leave="menu-enter" x-transition:leave-end="menu-from" @click="close()"
         {{ $attributes->class(['menu mt-1', $width, $align === 'right' ? 'right-0' : 'left-0']) }}>{{ $slot }}</div>
</div>
