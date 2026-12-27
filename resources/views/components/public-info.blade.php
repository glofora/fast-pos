@props(['canonical', 'description'])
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
