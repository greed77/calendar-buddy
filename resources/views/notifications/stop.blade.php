<x-layouts.app title="Notifications">
    <div class="mx-auto mt-16 max-w-sm rounded-lg border border-zinc-200 bg-white p-8 text-center shadow-sm">
        @if ($participant->notify_on_response)
            <h1 class="text-xl font-semibold">Stop notifications</h1>
            <p class="mt-2 text-sm text-zinc-600">Stop emailing you when someone responds to “{{ $participant->poll->title }}”?</p>
            <form method="POST" action="{{ request()->getRequestUri() }}" class="mt-6">
                @csrf
                <button class="w-full rounded-md bg-zinc-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-zinc-700">Stop emails</button>
            </form>
        @else
            <h1 class="text-xl font-semibold">Notifications are off</h1>
            <p class="mt-2 text-sm text-zinc-600">You won't get emails about responses to “{{ $participant->poll->title }}”.</p>
        @endif
    </div>
</x-layouts.app>
