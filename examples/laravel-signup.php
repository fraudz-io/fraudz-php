<?php

// Laravel: score a sign-up form, fail open if Fraudz can't be reached, and keep the lead id for later.
// Register the client once, e.g. in AppServiceProvider::register():
//     $this->app->singleton(\Fraudz\Fraudz::class, fn () => new \Fraudz\Fraudz(config('services.fraudz.secret')));

namespace App\Http\Controllers;

use Fraudz\Exception\ApiConnectionException;
use Fraudz\Fraudz;
use Illuminate\Http\Request;

class SignupController extends Controller
{
    public function store(Request $request, Fraudz $fraudz)
    {
        $data = $request->validate(['email' => 'required|email']);

        try {
            $result = $fraudz->checkLead(
                email: $data['email'],
                sessionId: $request->input('fraudz_session'),   // hidden field filled with Fraudz.sessionId()
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (ApiConnectionException) {
            $result = null;   // never lose a real customer because of a network problem
        }

        if ($result?->isBlocked()) {
            return back()->withErrors(['email' => "We couldn't create your account. Contact support if this is a mistake."]);
        }

        // ... create the account, storing $result?->leadId to report the outcome later:
        //     $fraudz->reportOutcome($leadId, 'genuine');   once the customer pays or sales qualifies them
        return redirect('/welcome');
    }
}
