<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'name', 'email', 'invited_at', 'responded_at', 'notify_on_response', 'notifications_confirmed_at'])]
class Participant extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Participant $participant) {
            $participant->token ??= Str::random(48);
        });
    }

    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
            'responded_at' => 'datetime',
            'notify_on_response' => 'boolean',
            'notifications_confirmed_at' => 'datetime',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /** Link that opens the poll as this participant, so they can change their answers. */
    public function personalUrl(): string
    {
        return route('polls.vote', ['poll' => $this->poll, 'token' => $this->token]);
    }

    /** Signed link proving that whoever opens it reads mail sent to the current address. */
    public function confirmNotificationsUrl(): string
    {
        return url(URL::temporarySignedRoute('notifications.confirm', now()->addDays(7), [
            'participant' => $this,
            'email' => $this->emailHash(),
        ], absolute: false));
    }

    public function stopNotificationsUrl(): string
    {
        return url(URL::signedRoute('notifications.stop', ['participant' => $this], absolute: false));
    }

    /** Ties a confirmation link to one address, so it can't confirm a different one entered later. */
    public function emailHash(): string
    {
        return hash('sha256', (string) $this->email);
    }
}
