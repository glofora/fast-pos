<footer class="public-links">
    <nav aria-label="FastPOS information">
        <a href="{{ url('/pricing') }}">Pricing</a>
        <a href="{{ url('/docs') }}">Docs</a>
        @foreach (App\Support\FastPosInfo::LINKS as $label => $href)
            <a href="{{ $href }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>
        @endforeach
    </nav>
    <a href="mailto:{{ App\Support\FastPosInfo::EMAIL }}">{{ App\Support\FastPosInfo::EMAIL }}</a>
</footer>
