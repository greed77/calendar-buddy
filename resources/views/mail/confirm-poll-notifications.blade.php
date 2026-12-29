<x-mail::message>
# {{ $poll->title }}

Someone, hopefully you, asked to be emailed at this address when people respond to this poll.

<x-mail::button :url="$url">
Confirm notifications
</x-mail::button>

If this wasn't you, ignore this email and you won't get any notifications. The link works for 7 days.
</x-mail::message>
