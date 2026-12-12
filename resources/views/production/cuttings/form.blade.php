<x-app-layout :title="__('New lay')">
    <x-page-header :title="__('New cutting lay')" icon="scissors"/>
    <form method="get" class="card p-3 mb-4 flex flex-wrap gap-2 items-end">
        <x-field name="order_id" label="Order" type="select" :options="\App\Support\Options::orders(true)" :value="$order?->id" class="min-w-72"/>
        <button class="btn-light"><x-icon name="refresh" class="w-4 h-4"/>{{ __('Load sizes') }}</button>
    </form>
    @if($order)
    <form method="post" action="{{ route('cuttings.store') }}" class="space-y-4" x-data="{ plies: 40, ratio: @js($sizes->mapWithKeys(fn ($s) => [$s => 1])), get total() { return Object.values(this.ratio).reduce((a, b) => a + (parseInt(b) || 0), 0) * (parseInt(this.plies) || 0) } }">@csrf
        <input type="hidden" name="order_id" value="{{ $order->id }}">
        <div class="card p-4 grid sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <x-field name="date" label="Date" type="date" :value="today()" required/>
            <x-field name="color" label="Color" type="select" :options="$colors->mapWithKeys(fn ($c) => [$c => $c])->all()" :empty="false" required/>
            <x-field name="lay_no" label="Lay no." type="number" :value="$nextLay" required/>
            <x-field name="marker_length" label="Marker length (m)" type="number" step="0.01"/>
            <div><label class="label">{{ __('Plies') }} *</label><input type="number" name="plies" x-model="plies" min="1" class="input" required></div>
            <x-field name="bundle_size" label="Pcs per bundle" type="number" :value="20" required/>
        </div>
        <div class="card p-4">
            <h3 class="font-semibold mb-3">{{ __('Size ratio in the marker') }}</h3>
            <div class="flex flex-wrap gap-3">@foreach($sizes as $s)
                <div class="w-20"><label class="label text-center">{{ $s }}</label><input type="number" min="0" max="20" name="ratio[{{ $s }}]" x-model="ratio['{{ $s }}']" class="input text-center"></div>
            @endforeach</div>
            <p class="mt-3">{{ __('Pieces in this lay') }}: <b x-text="window.bnDigits(String(total))"></b></p>
        </div>
        <div class="flex justify-end"><button class="btn-primary"><x-icon name="scissors" class="w-4 h-4"/>{{ __('Save and make bundles') }}</button></div>
    </form>
    @endif
</x-app-layout>
