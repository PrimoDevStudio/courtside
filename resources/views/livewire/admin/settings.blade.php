<div class="shell py-8 md:py-10 flex flex-col gap-5">
    <div>
        <h1 class="text-[38px]">Settings</h1>
        <p class="text-muted mt-1">How {{ config('app.name') }} presents your estate or club to members.</p>
    </div>

    @if ($notice)<p class="notice" role="status">{{ $notice }}</p>@endif

    <form wire:submit="save" class="grid gap-5 lg:grid-cols-2 items-start">
        <section class="panel p-5 flex flex-col gap-4">
            <h2 class="text-[24px]">Your estate or club</h2>
            <div class="flex flex-col gap-1.5">
                <label for="estate_name" class="label">Name</label>
                <input id="estate_name" wire:model="form.estate_name" class="input">
                <span class="text-xs text-muted">Shown under the logo, on the login page and in emails.</span>
                @error('form.estate_name')<span class="text-xs text-[#9a3b2f]">{{ $message }}</span>@enderror
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="house_rules" class="label">House rules</label>
                <textarea id="house_rules" wire:model="form.house_rules" rows="4" class="input h-auto py-2.5" placeholder="Shoes off on the courts. Cancel early so someone else can play."></textarea>
                <span class="text-xs text-muted">A short note in the footer of every member page. Leave empty to hide it.</span>
                @error('form.house_rules')<span class="text-xs text-[#9a3b2f]">{{ $message }}</span>@enderror
            </div>
        </section>

        <section class="panel p-5 flex flex-col gap-4">
            <h2 class="text-[24px]">Contact</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="contact_email" class="label">Email</label>
                    <input id="contact_email" type="email" wire:model="form.contact_email" class="input" placeholder="office@yourestate.com">
                    @error('form.contact_email')<span class="text-xs text-[#9a3b2f]">{{ $message }}</span>@enderror
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="contact_phone" class="label">Phone</label>
                    <input id="contact_phone" wire:model="form.contact_phone" class="input">
                </div>
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="office_hours" class="label">Office hours</label>
                <input id="office_hours" wire:model="form.office_hours" class="input" placeholder="Weekdays 08:00 to 17:00">
            </div>
            <p class="text-xs text-muted">Empty fields are left out of the footer.</p>
        </section>

        <section class="panel p-5 flex flex-col gap-4">
            <h2 class="text-[24px]">Reminders</h2>
            <div class="flex flex-col gap-1.5 max-w-xs">
                <label for="reminder_hours" class="label">Email a reminder this many hours before</label>
                <input id="reminder_hours" type="number" min="0" max="72" wire:model="form.reminder_hours" class="input">
                <span class="text-xs text-muted">Set to 0 to turn reminders off. Bookings made inside this window get no reminder.</span>
                @error('form.reminder_hours')<span class="text-xs text-[#9a3b2f]">{{ $message }}</span>@enderror
            </div>
        </section>

        <div class="lg:col-span-2"><button type="submit" class="btn-primary">Save settings</button></div>
    </form>
</div>
