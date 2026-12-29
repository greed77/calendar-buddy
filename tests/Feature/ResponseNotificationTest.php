<?php

namespace Tests\Feature;

use App\Livewire\CreatePoll;
use App\Livewire\ManagePoll;
use App\Livewire\VotePoll;
use App\Mail\ConfirmPollNotifications;
use App\Mail\PollActivity;
use App\Mail\PollResponseReceived;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ResponseNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $creator;

    private Poll $poll;

    protected function setUp(): void
    {
        parent::setUp();

        $this->creator = User::factory()->create(['email' => 'pat@example.com']);
        $this->poll = $this->creator->polls()->create([
            'title' => 'Kickoff', 'duration_minutes' => 60, 'timezone' => 'America/Chicago',
        ]);
        $this->poll->slots()->create([
            'starts_at' => CarbonImmutable::parse('2026-10-20 15:00'),
            'ends_at' => CarbonImmutable::parse('2026-10-20 16:00'),
        ]);

        Mail::fake();
    }

    private function answer(string $name, string $email = '', bool $notify = false, ?string $token = null): Testable
    {
        // Each call is a different visitor, so forget the previous one's session.
        session()->flush();

        return Livewire::test(VotePoll::class, ['poll' => $this->poll, 'token' => $token])
            ->set('name', $name)
            ->set('email', $email)
            ->set('notifyOnResponse', $notify)
            ->call('submit');
    }

    private function subscriber(array $attributes = []): Participant
    {
        return $this->poll->participants()->create($attributes + [
            'name' => 'Sam', 'email' => 'sam@client.com', 'responded_at' => now(),
            'notify_on_response' => true, 'notifications_confirmed_at' => now(),
        ]);
    }

    public function test_creator_is_emailed_on_the_first_answer_only(): void
    {
        $this->answer('Jordan')->assertHasNoErrors()->call('submit')->assertHasNoErrors();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(PollResponseReceived::class, fn ($mail) => $mail->hasTo('pat@example.com')
            && $mail->hasSubject('Jordan responded: Kickoff'));
    }

    public function test_an_invited_persons_first_answer_notifies_the_creator(): void
    {
        $invited = $this->poll->participants()->create(['email' => 'alex@client.com', 'invited_at' => now()]);

        $this->answer('Alex', token: $invited->token);

        Mail::assertQueued(PollResponseReceived::class, 1);
    }

    public function test_creator_can_turn_notifications_off(): void
    {
        Livewire::actingAs($this->creator)->test(ManagePoll::class, ['poll' => $this->poll])
            ->assertSet('notifyOnResponse', true)
            ->set('notifyOnResponse', false);
        $this->assertFalse($this->poll->refresh()->notify_on_response);
        auth()->logout();

        $this->answer('Jordan');

        Mail::assertNothingQueued();
    }

    public function test_create_page_saves_the_setting(): void
    {
        $start = now()->addWeek()->startOfHour()->toIso8601ZuluString();

        foreach ([true, false] as $notify) {
            $page = Livewire::actingAs($this->creator)->test(CreatePoll::class)->assertSet('notifyOnResponse', true);
            $page->set('title', 'New')->set('notifyOnResponse', $notify)->call('toggle', $start)->call('save')->assertHasNoErrors();

            $this->assertSame($notify, Poll::latest('id')->first()->notify_on_response);
        }
    }

    public function test_creators_own_answer_does_not_notify_them(): void
    {
        $this->actingAs($this->creator);

        $this->answer('Pat', 'pat@example.com', notify: true);

        Mail::assertNothingQueued();
    }

    public function test_creator_who_also_opted_in_as_a_voter_gets_one_email(): void
    {
        $this->subscriber(['email' => 'pat@example.com']);

        $this->answer('Jordan');

        Mail::assertQueuedCount(1);
        Mail::assertQueued(PollResponseReceived::class);
    }

    public function test_only_confirmed_voters_who_opted_in_are_emailed(): void
    {
        $this->subscriber();
        $this->subscriber(['email' => 'off@client.com', 'notify_on_response' => false]);
        $this->subscriber(['email' => 'unconfirmed@client.com', 'notifications_confirmed_at' => null]);

        $this->answer('Jordan');

        Mail::assertQueued(PollActivity::class, 1);
        Mail::assertQueued(PollActivity::class, fn ($mail) => $mail->hasTo('sam@client.com'));
    }

    public function test_voter_email_does_not_reveal_who_responded(): void
    {
        $this->subscriber();

        $this->answer('Jordan Client', 'jordan@client.com');

        Mail::assertQueued(PollActivity::class, function ($mail) {
            $mail->assertHasSubject('New response: Kickoff');
            $mail->assertDontSeeInHtml('Jordan');
            $mail->assertDontSeeInHtml('jordan@client.com');
            $mail->assertDontSeeInText('Jordan');
            $mail->assertSeeInHtml($mail->recipient->personalUrl());

            return true;
        });
    }

    public function test_names_cannot_add_links_to_the_creators_email(): void
    {
        $participant = $this->poll->participants()->create([
            'name' => "Eve\n\n[Sign in](https://evil.test) <a href=\"https://evil.test\">x</a>",
        ]);

        (new PollResponseReceived($participant))
            ->assertSeeInHtml('Eve [Sign in](https://evil.test)')
            ->assertDontSeeInHtml('<a href="https://evil.test"', false);
    }

    public function test_opting_in_requires_an_email(): void
    {
        $this->answer('Jordan', notify: true)->assertHasErrors('email');

        $this->assertSame(0, Participant::count());
    }

    public function test_walk_up_voter_must_confirm_their_address(): void
    {
        $this->answer('Jordan', 'jordan@client.com', notify: true)
            ->assertSet('confirmationPending', true)
            ->assertSee('open the confirmation link');

        $participant = Participant::sole();
        $this->assertNull($participant->notifications_confirmed_at);
        Mail::assertQueued(ConfirmPollNotifications::class, function ($mail) use ($participant) {
            $mail->assertDontSeeInHtml($participant->token);

            return $mail->hasTo('jordan@client.com');
        });

        $url = $participant->confirmNotificationsUrl();

        // Mail scanners open links, so opening one must not confirm anything.
        $this->get($url)->assertOk()->assertSee('Confirm');
        $this->assertNull($participant->refresh()->notifications_confirmed_at);

        $this->post($url)->assertOk()->assertSee('all set');
        $this->assertNotNull($participant->refresh()->notifications_confirmed_at);
    }

    public function test_invited_and_signed_in_voters_skip_confirmation(): void
    {
        $invited = $this->poll->participants()->create(['email' => 'alex@client.com', 'invited_at' => now()]);
        $this->answer('Alex', 'alex@client.com', notify: true, token: $invited->token)->assertSet('confirmationPending', false);

        $this->actingAs(User::factory()->create(['email' => 'kim@example.com']));
        $this->answer('Kim', 'kim@example.com', notify: true)->assertSet('confirmationPending', false);

        $this->assertSame(2, Participant::whereNotNull('notifications_confirmed_at')->count());
        Mail::assertNotQueued(ConfirmPollNotifications::class);
    }

    public function test_changing_address_needs_a_new_confirmation(): void
    {
        $page = $this->answer('Jordan', 'jordan@client.com', notify: true);
        $participant = Participant::sole();
        $oldUrl = $participant->confirmNotificationsUrl();
        $this->post($oldUrl)->assertOk();

        $page->set('email', 'victim@client.com')->call('submit')->assertSet('confirmationPending', true);

        $this->assertNull($participant->refresh()->notifications_confirmed_at);
        $this->post($oldUrl)->assertForbidden();
        $this->assertNull($participant->refresh()->notifications_confirmed_at);
    }

    public function test_confirmation_emails_to_one_address_are_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->answer("Bot {$i}", 'victim@client.com', notify: true);
        }

        Mail::assertQueued(ConfirmPollNotifications::class, 3);
    }

    public function test_stop_link_turns_notifications_off(): void
    {
        $participant = $this->subscriber();
        $url = $participant->stopNotificationsUrl();

        $this->get($url)->assertOk()->assertSee('Stop emails');
        $this->assertTrue($participant->refresh()->notify_on_response);

        $this->post($url)->assertOk()->assertSee('Notifications are off');
        $this->assertFalse($participant->refresh()->notify_on_response);
    }

    public function test_unsigned_links_are_rejected(): void
    {
        $participant = $this->subscriber();

        $this->post(route('notifications.stop', $participant))->assertForbidden();
        $this->post(route('notifications.confirm', $participant))->assertForbidden();
        $this->assertTrue($participant->refresh()->notify_on_response);
    }
}
