<div class="shell py-8 md:py-10 flex flex-col gap-5">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <h1 class="text-[38px]">Members</h1>
        <div class="w-72 max-sm:w-full">
            <label for="search" class="sr-only">Search members</label>
            <input id="search" wire:model.live.debounce.300ms="search" class="input" placeholder="Search name, email or unit">
        </div>
    </div>

    @if ($notice)<p class="notice" role="status">{{ $notice }}</p>@endif

    <form wire:submit="invite" class="card p-5 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-[24px]">Invite a member</h2>
            <button type="button" wire:click="$toggle('importing')" class="btn h-10">{{ $importing ? 'Close import' : 'Import a list' }}</button>
        </div>
        <div class="grid grid-cols-[1.2fr_1.5fr_0.7fr_0.8fr_auto] gap-3 items-end max-lg:grid-cols-2 max-sm:grid-cols-1">
            <div class="flex flex-col gap-1.5"><label for="name" class="label">Name</label><input id="name" wire:model="name" class="input">@error('name')<span class="text-xs text-[#9b2c2c]">{{ $message }}</span>@enderror</div>
            <div class="flex flex-col gap-1.5"><label for="email" class="label">Email</label><input id="email" type="email" wire:model="email" class="input">@error('email')<span class="text-xs text-[#9b2c2c]">{{ $message }}</span>@enderror</div>
            <div class="flex flex-col gap-1.5"><label for="unit" class="label">Unit</label><input id="unit" wire:model="unit" class="input" placeholder="14B"></div>
            <div class="flex flex-col gap-1.5"><label for="role" class="label">Role</label><select id="role" wire:model="role" class="input"><option value="member">Member</option><option value="admin">Admin</option></select></div>
            <button type="submit" class="btn-primary">Send invite</button>
        </div>
        <p class="text-xs text-muted">Booking limits apply per member. The unit is shown on the schedule so you can see who is who.</p>
    </form>

    @if ($importing)
        <section class="card p-5 flex flex-col gap-4" aria-label="Import members">
            <div>
                <h2 class="text-[24px]">Import members</h2>
                <p class="text-[14px] text-muted mt-1">Paste rows from a spreadsheet or a CSV file: name, email, unit. Unit is optional. Everyone gets an email to set their password.</p>
            </div>
            <textarea wire:model="paste" rows="7" class="input h-auto py-2.5 font-mono text-[13px]" placeholder="Name, Email, Unit&#10;Kirsten Larsen, kirsten@example.com, 14B&#10;James Novak, james@example.com, 3A"></textarea>
            <div class="flex gap-2">
                <button type="button" wire:click="previewImport" class="btn">Check the list</button>
                @if (collect($preview)->whereNull('problem')->isNotEmpty())
                    <button type="button" wire:click="import" wire:confirm="Create {{ collect($preview)->whereNull('problem')->count() }} members and email each an invite?" class="btn-primary">Import {{ collect($preview)->whereNull('problem')->count() }} and send invites</button>
                @endif
            </div>
            @if ($preview)
                <div class="overflow-x-auto border border-line rounded-[3px]">
                    <table class="w-full min-w-[520px] text-sm">
                        <thead><tr class="text-left text-muted text-[13px]"><th class="px-4 py-2.5 font-medium">Name</th><th class="px-4 py-2.5 font-medium">Email</th><th class="px-4 py-2.5 font-medium">Unit</th><th class="px-4 py-2.5 font-medium">Status</th></tr></thead>
                        <tbody>
                            @foreach ($preview as $row)
                                <tr class="border-t border-line">
                                    <td class="px-4 py-2.5">{{ $row['name'] ?: '–' }}</td>
                                    <td class="px-4 py-2.5 text-muted">{{ $row['email'] ?: '–' }}</td>
                                    <td class="px-4 py-2.5">{{ $row['unit'] ?: '–' }}</td>
                                    <td class="px-4 py-2.5">@if ($row['problem'])<span class="text-[#9a3b2f]">{{ $row['problem'] }}</span>@else<span class="text-free-ink">Ready</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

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
