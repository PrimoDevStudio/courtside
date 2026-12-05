<div class="p-7 max-md:p-4 flex flex-col gap-5">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <h1 class="font-display text-[26px] font-semibold">Members</h1>
        <div class="w-72 max-sm:w-full">
            <label for="search" class="sr-only">Search members</label>
            <input id="search" wire:model.live.debounce.300ms="search" class="input" placeholder="Search name, email or unit">
        </div>
    </div>

    @if ($notice)<p class="notice" role="status">{{ $notice }}</p>@endif

    <form wire:submit="invite" class="card p-5 flex flex-col gap-4">
        <h2 class="font-display font-semibold text-lg">Invite a member</h2>
        <div class="grid grid-cols-[1.2fr_1.5fr_0.7fr_0.8fr_auto] gap-3 items-end max-lg:grid-cols-2 max-sm:grid-cols-1">
            <div class="flex flex-col gap-1.5"><label for="name" class="label">Name</label><input id="name" wire:model="name" class="input">@error('name')<span class="text-xs text-[#9b2c2c]">{{ $message }}</span>@enderror</div>
            <div class="flex flex-col gap-1.5"><label for="email" class="label">Email</label><input id="email" type="email" wire:model="email" class="input">@error('email')<span class="text-xs text-[#9b2c2c]">{{ $message }}</span>@enderror</div>
            <div class="flex flex-col gap-1.5"><label for="unit" class="label">Unit</label><input id="unit" wire:model="unit" class="input" placeholder="14B"></div>
            <div class="flex flex-col gap-1.5"><label for="role" class="label">Role</label><select id="role" wire:model="role" class="input"><option value="member">Member</option><option value="admin">Admin</option></select></div>
            <button type="submit" class="btn-primary">Send invite</button>
        </div>
        <p class="text-xs text-muted">Booking limits apply per member. The unit is shown on the schedule so you can see who is who.</p>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[560px] text-sm">
            <thead><tr class="text-left text-muted text-[13px]"><th class="px-5 py-3 font-medium">Name</th><th class="px-5 py-3 font-medium">Email</th><th class="px-5 py-3 font-medium">Unit</th><th class="px-5 py-3 font-medium">Role</th><th class="px-5 py-3 font-medium">Upcoming</th></tr></thead>
            <tbody>
                @forelse ($members as $m)
                    <tr class="border-t border-line" wire:key="m-{{ $m->id }}">
                        <td class="px-5 py-3 font-medium">{{ $m->name }}</td>
                        <td class="px-5 py-3 text-muted">{{ $m->email }}</td>
                        <td class="px-5 py-3">{{ $m->unit?->name ?? '–' }}</td>
                        <td class="px-5 py-3">{{ ucfirst($m->role) }}</td>
                        <td class="px-5 py-3 tabular-nums">{{ $m->upcoming_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-muted">No members match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $members->links() }}
</div>
