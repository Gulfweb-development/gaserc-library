@env('local')
{{-- Dynamic: resolved at render, so view:cache works on production where the dev-only package is absent. --}}
<x-dynamic-component component="login-link" label="Developer Login" guard="admin" />
@endenv
