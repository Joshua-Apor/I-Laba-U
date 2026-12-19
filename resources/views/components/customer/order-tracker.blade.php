@props(['status'])

@php
    $steps = ['Processing' => 'fa-shirt', 'Ready for Pickup' => 'fa-bag-shopping', 'Completed' => 'fa-circle-check'];
    $current = array_search($status, array_keys($steps), true);
    $messages = [
        'Processing' => 'We’re washing and folding your laundry.',
        'Ready for Pickup' => 'Your laundry is ready. Drop by the shop to pick it up.',
        'Completed' => 'This order was picked up. Thank you!',
    ];
@endphp

@if ($status === 'Cancelled')
    <p class="flex items-center gap-2 rounded-xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700"><i class="fa-solid fa-ban" aria-hidden="true"></i>This order was cancelled.</p>
@else
    <div>
        <ol class="flex items-start" aria-label="Order progress">
            @foreach ($steps as $label => $icon)
                @php $index = $loop->index; $done = $index < $current; $active = $index === $current; @endphp
                <li class="relative flex flex-1 flex-col items-center text-center" @if ($active) aria-current="step" @endif>
                    @unless ($loop->first)
                        <span class="absolute right-1/2 top-[1.1rem] h-0.5 w-full {{ $index <= $current ? 'bg-[#d92d7d]' : 'bg-[#f1dfe8]' }}" aria-hidden="true"></span>
                    @endunless
                    <span class="relative z-10 grid size-9 place-items-center rounded-full text-sm {{ $done || $active ? 'bg-[#d92d7d] text-white' : 'bg-[#f6e9ef] text-[#b690a3]' }} {{ $active ? 'ring-4 ring-pink-200' : '' }}">
                        <i class="fa-solid {{ $done ? 'fa-check' : $icon }}" aria-hidden="true"></i>
                    </span>
                    <span class="mt-2 text-[0.7rem] font-bold leading-tight sm:text-xs {{ $done || $active ? 'text-[#54263f]' : 'text-[#b690a3]' }}">{{ $label }}</span>
                </li>
            @endforeach
        </ol>
        <p class="mt-4 text-sm text-[#805c70]">{{ $messages[$status] ?? '' }}</p>
    </div>
@endif
