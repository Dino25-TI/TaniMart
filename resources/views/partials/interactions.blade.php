@once
    <link rel="stylesheet" href="{{ asset('css/interactions.css') }}?v={{ filemtime(public_path('css/interactions.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/accessibility.css') }}?v={{ filemtime(public_path('css/accessibility.css')) }}">
    <script src="{{ asset('js/interactions.js') }}?v={{ filemtime(public_path('js/interactions.js')) }}" defer></script>
    @if(session('success'))
        <template id="tm-ui-flash">{{ session('success') }}</template>
    @endif
@endonce
