<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Signed links from notification emails. Opening a link only shows a button:
 * mail scanners open links by themselves, so a GET must not change anything.
 */
class PollNotificationController extends Controller
{
    public function confirm(Request $request, Participant $participant): View
    {
        // The address was changed after this link was sent.
        abort_unless(hash_equals($participant->emailHash(), (string) $request->query('email')), 403);

        if ($request->isMethod('post') && $participant->notify_on_response) {
            $participant->update(['notifications_confirmed_at' => now()]);
        }

        return view('notifications.confirm', ['participant' => $participant]);
    }

    public function stop(Request $request, Participant $participant): View
    {
        if ($request->isMethod('post')) {
            $participant->update(['notify_on_response' => false]);
        }

        return view('notifications.stop', ['participant' => $participant]);
    }
}
