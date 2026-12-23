User-agent: *
@foreach (['login', 'register', 'profile', 'teams', 'invite', 'notifications', 'users', 'applications', 'reports', 'audit', 'events/new', 'volunteer/thanks'] as $path)
Disallow: /{{ $path }}
@endforeach

Sitemap: {{ route('sitemap') }}
