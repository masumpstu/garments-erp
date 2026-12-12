@php
    $fonts = config('erp.fonts');
    $bnRange = 'U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0-1CF9, U+200C-200D, U+20B9, U+25CC, U+A8F1';
    $latinRange = 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD';
    $customFonts = [];
    try { $customFonts = installed() ? \App\Models\CustomFont::all() : collect(); } catch (\Throwable $e) { $customFonts = collect(); }
    $family = function ($key) use ($fonts, $customFonts) {
        if (isset($fonts[$key])) return "'".$fonts[$key][1]."'";
        $cf = $customFonts->firstWhere('id', (int) str_replace('custom-', '', (string) $key));
        return $cf ? "'".$cf->family."'" : "'Tiro Bangla'";
    };
    $fav = setting('favicon');
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if($fav)<link rel="icon" href="{{ asset('storage/'.$fav) }}">@else<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230f766e'/%3E%3Cpath d='M9 22V10h9M9 16h7' stroke='white' stroke-width='3' fill='none'/%3E%3C/svg%3E">@endif
<style>
@foreach($fonts as $key => [$label, $fam, $prefix, $weights])
@foreach($weights as $w)
@font-face{font-family:'{{ $fam }}';font-style:normal;font-weight:{{ $w }};font-display:swap;src:url('{{ asset('fonts/'.$prefix.'-bengali-'.$w.'-normal.woff2') }}') format('woff2');unicode-range:{{ $bnRange }};}
@font-face{font-family:'{{ $fam }}';font-style:normal;font-weight:{{ $w }};font-display:swap;src:url('{{ asset('fonts/'.$prefix.'-latin-'.$w.'-normal.woff2') }}') format('woff2');unicode-range:{{ $latinRange }};}
@endforeach
@endforeach
@foreach($customFonts as $cf)
@font-face{font-family:'{{ $cf->family }}';font-display:swap;src:url('{{ asset('storage/'.$cf->file_path) }}');}
@endforeach
:root{
  --c-primary: {{ setting('primary_color') }};
  --c-accent: {{ setting('accent_color') }};
  --c-bg: {{ setting('bg_color') }};
  --c-surface: {{ setting('surface_color') }};
  --c-text: {{ setting('text_color') }};
  --f-body: {!! $family(setting('body_font')) !!};
  --f-heading: {!! $family(setting('heading_font')) !!};
  --fs-desktop: {{ (float) setting('font_size_desktop') }}px;
  --fs-mobile: {{ (float) setting('font_size_mobile') }}px;
  --lh: {{ (float) setting('line_height') }};
  --lh-h: {{ (float) setting('heading_line_height') }};
  --radius: {{ (int) setting('radius') }}px;
}
</style>
<script>
(function(){var d=localStorage.getItem('erp_dark');if(d==='1'||(d===null&&{{ setting('dark_mode_default') ? 'true' : 'false' }}))document.documentElement.classList.add('dark');var s=localStorage.getItem('erp_scale');if(s)document.documentElement.style.setProperty('--scale',s);})();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
