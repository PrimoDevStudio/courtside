<div class="shell py-12 md:py-16">
    <section class="panel p-10 text-center max-w-xl mx-auto">
        <h1 class="text-[34px]">Nothing to book yet</h1>
        @if ($admin)
            <p class="mt-2 text-muted">Add your first facility, such as a pool, courts or a meeting room, and it opens to members straight away.</p>
            <a href="{{ route('admin.facilities') }}" class="btn-primary mt-6">Add a facility</a>
        @else
            <p class="mt-2 text-muted">The estate office is still setting things up. Check back soon.</p>
        @endif
    </section>
</div>
