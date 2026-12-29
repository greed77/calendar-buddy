<x-mail::message>
# {{ $poll->title }}

{{-- The name is public input. Markdown isn't parsed inside an HTML block, so it can't add links. --}}
<p><strong>{{ $name }}</strong> answered your poll.</p>

<x-mail::button :url="$url">
See the responses
</x-mail::button>

You can turn these emails off on the poll's page.
</x-mail::message>
