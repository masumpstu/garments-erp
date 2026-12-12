<x-app-layout :title="__('Payroll Reports')">
    <x-page-header :title="__('Payroll Reports')" icon="printer"/>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach($types as $k => $t)
            <a href="{{ route('payroll.report', $k) }}" class="card card-pad hover:shadow-md transition flex items-center gap-3"><x-icon name="file" class="w-6 h-6 text-primary"/><span class="font-medium">{{ __($t) }}</span></a>
        @endforeach
    </div>
</x-app-layout>
