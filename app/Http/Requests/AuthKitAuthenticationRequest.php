<?php

namespace App\Http\Requests;

use Laravel\WorkOS\Http\Requests\AuthKitAuthenticationRequest as WorkosAuthKitAuthenticationRequest;

class AuthKitAuthenticationRequest extends WorkosAuthKitAuthenticationRequest
{
    protected function ensureStateIsValid(): void
    {
        $queryState = $this->query('state');
        $sessionState = $this->session()->get('state');

        abort_unless(is_string($queryState) && is_string($sessionState), 403);

        $decodedQuery = json_decode($queryState, true);
        $decodedSession = json_decode($sessionState, true);

        $queryToken = is_array($decodedQuery) ? ($decodedQuery['state'] ?? null) : null;
        $sessionToken = is_array($decodedSession) ? ($decodedSession['state'] ?? null) : null;

        abort_unless(
            is_string($queryToken) && is_string($sessionToken)
                && $queryToken !== '' && $sessionToken !== ''
                && hash_equals($sessionToken, $queryToken),
            403,
        );

        $this->session()->forget('state');
    }
}
