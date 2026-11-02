{{-- Plays a short-lived signed audio URL (BRD §22.5: audio is never public). --}}
@php($url = $getState())
<div>
    @if ($url)
        <audio controls preload="none" src="{{ $url }}" style="width: 100%; max-width: 26rem; height: 2.5rem;"></audio>
    @else
        <span class="text-sm text-gray-500 dark:text-gray-400">No audio</span>
    @endif
</div>
