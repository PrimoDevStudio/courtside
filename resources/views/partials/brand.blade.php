<a href="{{ route('home') }}" class="flex flex-col leading-none">
    <span class="font-display text-[26px] font-bold tracking-[0.01em]">{{ config('app.name') }}</span>
    <span class="mt-1 text-[11.5px] tracking-[0.22em] text-muted">{{ \App\Support\Settings::estateName() }}</span>
</a>
