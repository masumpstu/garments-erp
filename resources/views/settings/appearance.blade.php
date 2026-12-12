@php
    $themes = config('erp.themes');
    $init = [
        'theme' => setting('theme'), 'primary_color' => setting('primary_color'), 'accent_color' => setting('accent_color'),
        'bg_color' => setting('bg_color'), 'surface_color' => setting('surface_color'), 'text_color' => setting('text_color'),
        'heading_font' => setting('heading_font'), 'body_font' => setting('body_font'),
        'font_size_desktop' => setting('font_size_desktop'), 'font_size_mobile' => setting('font_size_mobile'),
        'line_height' => setting('line_height'), 'heading_line_height' => setting('heading_line_height'), 'radius' => setting('radius'),
    ];
    $families = [];
    foreach (config('erp.fonts') as $k => $f) $families[$k] = $f[1];
    foreach ($custom as $cf) $families['custom-'.$cf->id] = $cf->family;
@endphp
<x-app-layout :title="__('Appearance')">
    <x-page-header :title="__('Appearance')" icon="palette" :subtitle="__('Colours, fonts, logo and size. Changes show in the preview before you save.')">
        <form method="post" action="{{ route('settings.appearance.reset') }}" onsubmit="return confirm('{{ __('Reset colours and fonts to default?') }}')">@csrf<button class="btn-light"><x-icon name="refresh" class="w-4 h-4"/>{{ __('Reset to default') }}</button></form>
    </x-page-header>

    <form method="post" action="{{ route('settings.appearance.save') }}" enctype="multipart/form-data"
          x-data='appearance(@json($init), @json($themes), @json($families))' class="grid xl:grid-cols-5 gap-5">@csrf
        <div class="xl:col-span-3 space-y-5">
            <div class="card p-5">
                <h3 class="font-semibold mb-3">{{ __('Ready themes') }}</h3>
                <input type="hidden" name="theme" :value="s.theme">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <template x-for="(t, key) in themes" :key="key">
                        <button type="button" @click="applyTheme(key)" class="rounded-xl border p-3 text-left transition" :class="s.theme===key ? 'border-primary ring-2 ring-primary/30' : 'border-line'">
                            <div class="flex gap-1 mb-2"><span class="h-6 w-6 rounded-full" :style="`background:${t.primary}`"></span><span class="h-6 w-6 rounded-full" :style="`background:${t.accent}`"></span><span class="h-6 w-6 rounded-full border" :style="`background:${t.bg}`"></span></div>
                            <div class="text-sm" x-text="t.label"></div>
                        </button>
                    </template>
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-center justify-between mb-3"><h3 class="font-semibold">{{ __('Custom colours') }}</h3>
                    <label class="btn-light btn-sm cursor-pointer"><x-icon name="image" class="w-4 h-4"/>{{ __('Theme from logo') }}<input type="file" accept="image/*" class="hidden" @change="fromLogo($event)"></label></div>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    @foreach(['primary_color' => 'Primary', 'accent_color' => 'Accent', 'bg_color' => 'Background', 'surface_color' => 'Card', 'text_color' => 'Text'] as $k => $l)
                        <div><label class="label">{{ __($l) }}</label>
                            <div class="flex items-center gap-2"><input type="color" name="{{ $k }}" x-model="s.{{ $k }}" @input="s.theme='custom'" class="h-10 w-12 rounded border border-line"><input class="input py-1 text-xs" x-model="s.{{ $k }}"></div></div>
                    @endforeach
                </div>
                <label class="mt-4 flex items-center gap-2 text-sm"><input type="hidden" name="dark_mode_default" value="0"><input type="checkbox" name="dark_mode_default" value="1" @checked(setting('dark_mode_default')) class="rounded"> {{ __('Dark mode by default (each user can switch)') }}</label>
            </div>

            <div class="card p-5">
                <h3 class="font-semibold mb-3">{{ __('Fonts & size') }}</h3>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="label">{{ __('Heading font') }}</label><select name="heading_font" x-model="s.heading_font" class="input">@foreach($fonts as $fk => $fl)<option value="{{ $fk }}">{{ $fl }}</option>@endforeach</select></div>
                    <div><label class="label">{{ __('Body font') }}</label><select name="body_font" x-model="s.body_font" class="input">@foreach($fonts as $fk => $fl)<option value="{{ $fk }}">{{ $fl }}</option>@endforeach</select></div>
                    <div><label class="label">{{ __('Font size — desktop') }}: <span x-text="s.font_size_desktop"></span>px</label><input type="range" min="13" max="20" step="0.5" name="font_size_desktop" x-model="s.font_size_desktop" class="w-full accent-[var(--c-primary)]"></div>
                    <div><label class="label">{{ __('Font size — mobile') }}: <span x-text="s.font_size_mobile"></span>px</label><input type="range" min="13" max="20" step="0.5" name="font_size_mobile" x-model="s.font_size_mobile" class="w-full"></div>
                    <div><label class="label">{{ __('Line height (Bangla text)') }}: <span x-text="s.line_height"></span></label><input type="range" min="1.4" max="2.1" step="0.05" name="line_height" x-model="s.line_height" class="w-full"></div>
                    <div><label class="label">{{ __('Heading line height') }}: <span x-text="s.heading_line_height"></span></label><input type="range" min="1.1" max="1.8" step="0.05" name="heading_line_height" x-model="s.heading_line_height" class="w-full"></div>
                    <div><label class="label">{{ __('Corner roundness') }}: <span x-text="s.radius"></span>px</label><input type="range" min="0" max="20" name="radius" x-model="s.radius" class="w-full"></div>
                </div>
            </div>

            <div class="card p-5">
                <h3 class="font-semibold mb-3">{{ __('Logo, favicon & login page') }}</h3>
                <div class="grid sm:grid-cols-3 gap-4">
                    @foreach(['logo' => 'Logo', 'favicon' => 'Favicon', 'login_image' => 'Login page image'] as $k => $l)
                        <div><label class="label">{{ __($l) }}</label>
                            @if(setting($k))<img src="{{ asset('storage/'.setting($k)) }}" class="h-16 mb-2 rounded object-contain bg-subtle"><label class="text-xs flex gap-1 mb-1"><input type="checkbox" name="remove_{{ $k }}" value="1"> {{ __('Remove') }}</label>@endif
                            <input type="file" name="{{ $k }}" accept="image/*" class="input py-1 text-xs"></div>
                    @endforeach
                </div>
                <div class="grid sm:grid-cols-2 gap-4 mt-4">
                    <x-field name="login_title" :label="__('Login title')" :value="setting('login_title')"/>
                    <x-field name="login_subtitle" :label="__('Login subtitle')" :value="setting('login_subtitle')"/>
                </div>
            </div>
            <button class="btn-primary">{{ __('Save appearance') }}</button>
        </div>

        <div class="xl:col-span-2">
            <div class="sticky top-20">
                <div class="text-sm text-muted mb-2">{{ __('Live preview') }}</div>
                <div class="rounded-2xl border border-line overflow-hidden shadow-sm" :style="previewStyle()">
                    <div class="p-3 flex items-center gap-2" :style="`background:${s.primary_color};color:#fff`">
                        <span class="h-7 w-7 rounded-lg bg-white/20 grid place-items-center">E</span><b :style="`font-family:${fam(s.heading_font)}`">{{ setting('app_name_bn') }}</b>
                    </div>
                    <div class="p-4 space-y-3" :style="`background:${s.bg_color}`">
                        <h2 class="text-xl font-semibold" :style="`font-family:${fam(s.heading_font)};line-height:${s.heading_line_height}`">আজকের উপস্থিতি ৯৪.৫%</h2>
                        <div class="p-3 border" :style="`background:${s.surface_color};border-radius:${s.radius}px;box-shadow:0 1px 3px rgba(0,0,0,.06)`">
                            <p>শ্রমিকের বেতন, ওভারটাইম ও ছুটির হিসাব এক জায়গায়। লাইন-৩ এর আজকের উৎপাদন লক্ষ্য ১,২০০ পিস।</p>
                            <p class="text-sm opacity-70">English text: Line efficiency 62% · OT 2h</p>
                        </div>
                        <div class="flex gap-2">
                            <span class="px-3 py-1.5 text-white text-sm" :style="`background:${s.primary_color};border-radius:${s.radius}px`">সংরক্ষণ</span>
                            <span class="px-3 py-1.5 text-white text-sm" :style="`background:${s.accent_color};border-radius:${s.radius}px`">অনুমোদন</span>
                        </div>
                    </div>
                </div>

                <div class="card p-5 mt-5">
                    <h3 class="font-semibold mb-3">{{ __('Upload a font') }}</h3>
                    <div class="space-y-2" x-data>
                        <input form="fontform" name="name" class="input" placeholder="{{ __('Font name') }}" required>
                        <input form="fontform" type="file" name="font" accept=".ttf,.otf,.woff,.woff2" class="input py-1 text-xs" required>
                        <button form="fontform" class="btn-light btn-sm"><x-icon name="upload" class="w-4 h-4"/>{{ __('Upload') }}</button>
                    </div>
                    @foreach($custom as $cf)
                        <div class="flex items-center justify-between mt-3 text-sm border-t border-line pt-2"><span style="font-family:'{{ $cf->family }}'">{{ $cf->name }} — আমার সোনার বাংলা</span>
                            <button form="delfont{{ $cf->id }}" class="text-red-600 text-xs">{{ __('Delete') }}</button></div>
                    @endforeach
                </div>
            </div>
        </div>
    </form>
    <form id="fontform" method="post" action="{{ route('settings.fonts.upload') }}" enctype="multipart/form-data">@csrf</form>
    @foreach($custom as $cf)<form id="delfont{{ $cf->id }}" method="post" action="{{ route('settings.fonts.delete', $cf) }}">@csrf @method('delete')</form>@endforeach

    <script>
        function appearance(init, themes, families) {
            return {
                s: init, themes, families,
                fam(k) { return `'${this.families[k] || 'Tiro Bangla'}'`; },
                applyTheme(key) { const t = this.themes[key]; Object.assign(this.s, { theme: key, primary_color: t.primary, accent_color: t.accent, bg_color: t.bg, surface_color: t.surface, text_color: t.text }); },
                async fromLogo(e) { const f = e.target.files[0]; if (!f) return; const p = await window.paletteFromImage(f); if (p.primary) this.s.primary_color = p.primary; if (p.accent) this.s.accent_color = p.accent; this.s.theme = 'custom'; },
                previewStyle() { return `color:${this.s.text_color};font-family:${this.fam(this.s.body_font)};font-size:${window.innerWidth < 768 ? this.s.font_size_mobile : this.s.font_size_desktop}px;line-height:${this.s.line_height}`; },
            };
        }
    </script>
</x-app-layout>
