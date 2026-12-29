<x-mail::message>
# {{ $poll->title }}

Someone new responded to this poll.

<x-mail::button :url="$url">
See the latest totals
</x-mail::button>

This link is personal to you, and you can use it to change your answers.

You asked to hear about new responses. [Stop these emails]({{ $stopUrl }})
</x-mail::message>
