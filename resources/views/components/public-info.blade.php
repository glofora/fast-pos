@props(['canonical', 'description', 'title'])
<title>{{ $title }}</title>
<meta property="og:type" content="website">
<meta property="og:site_name" content="FastPOS">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta name="twitter:card" content="summary">
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
<link rel="alternate" type="text/markdown" href="{{ url('/llms.txt') }}">
<script type="application/ld+json">{!! Illuminate\Support\Js::encode(App\Support\FastPosInfo::schema()) !!}</script>
<script>
    if (typeof navigator.modelContext?.registerTool === 'function') {
        navigator.modelContext.registerTool({
            ...{{ Illuminate\Support\Js::from(App\Support\FastPosInfo::tool()) }},
            async execute() {
                return { content: [{ type: 'text', text: {{ Illuminate\Support\Js::from(App\Support\FastPosInfo::markdown()) }} }] };
            }
        });
    }
</script>
