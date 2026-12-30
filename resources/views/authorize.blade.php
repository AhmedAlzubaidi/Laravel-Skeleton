@include('admin', [
    'page' => 'authorize',
    'title' => 'Authorize access',
    'props' => [
        'clientName' => $client->name,
        'authToken' => $authToken,
        'admin' => $user->isAdmin(),
        'scopes' => $scopes,
        'approveUrl' => route('passport.authorizations.approve'),
        'denyUrl' => route('passport.authorizations.deny'),
    ],
])
