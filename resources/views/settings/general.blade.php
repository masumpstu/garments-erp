<x-app-layout :title="__('Settings')">
    <x-page-header :title="__('Settings')" icon="settings"/>
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach($groups as $k => [$label, $f])
            <a href="{{ route('settings.general', ['tab' => $k]) }}" class="{{ $tab === $k ? 'btn-primary' : 'btn-light' }} btn-sm">{{ __($label) }}</a>
        @endforeach
        <a href="{{ route('settings.appearance') }}" class="btn-light btn-sm"><x-icon name="palette" class="w-4 h-4"/>{{ __('Appearance') }}</a>
    </div>
    <form method="post" action="{{ route('settings.save') }}" class="card p-5">@csrf
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="grid md:grid-cols-2 gap-4">
            @foreach($groups[$tab][1] as $key => $f)
                @php $val = setting($key); if ($f[1] === 'password' && $val) $val = '********'; @endphp
                <x-field :name="$key" :label="__($f[0])" :type="$f[1] === 'password' ? 'text' : $f[1]" :value="$val" :options="$f[2] ?? []" :empty="false" step="any"/>
            @endforeach
        </div>
        @if($tab === 'rules')
            <p class="mt-4 text-sm text-muted">{{ __('OT is always recorded from the real punch time. Limits and approval only raise a red flag for review; they never cut or change recorded hours.') }}</p>
        @endif
        <div class="mt-5"><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>
</x-app-layout>
