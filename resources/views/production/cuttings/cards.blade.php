<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><title>{{ __('Bundle cards') }} {{ $c->cutting_no }}</title>
<style>
    @page { size: A4; margin: 8mm; }
    body { font-family: 'Tiro Bangla', 'Hind Siliguri', sans-serif; margin: 0; color: #111; }
    .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 3mm; }
    .card { border: 1px dashed #555; padding: 2.5mm; font-size: 10px; break-inside: avoid; height: 42mm; box-sizing: border-box; display: flex; flex-direction: column; justify-content: space-between; }
    .no { font-size: 15px; font-weight: bold; font-family: monospace; }
    .row { display: flex; justify-content: space-between; }
    .bar svg { width: 100%; height: 30px; }
    .tear { border-top: 1px dotted #999; margin-top: 1mm; padding-top: 1mm; display: flex; justify-content: space-between; }
    @media screen { body { background: #eee; } .page { background: #fff; width: 194mm; margin: 10px auto; padding: 8mm; } .print { position: fixed; top: 10px; right: 10px; padding: 8px 14px; } }
    @media print { .print { display: none; } }
</style></head>
<body><button class="print" onclick="window.print()">{{ __('Print') }}</button>
<div class="page"><div class="grid">
@foreach($c->bundles as $b)
    <div class="card">
        <div class="row"><span class="no">{{ $b->bundle_no }}</span><span>{{ setting('company_short', $c->order?->buyer?->code) }}</span></div>
        <div class="row"><span>PO: <b>{{ $c->order?->po_no }}</b></span><span>{{ __('Style') }}: <b>{{ $c->order?->style?->style_no }}</b></span></div>
        <div class="row"><span>{{ __('Color') }}: <b>{{ $b->color }}</b></span><span>{{ __('Size') }}: <b>{{ $b->size }}</b></span><span>{{ __('Qty') }}: <b>{{ $b->qty }}</b></span></div>
        <div class="bar">{!! barcode_svg($b->bundle_no, 30, 1.3) !!}</div>
        <div class="tear"><span>{{ __('Lay') }} {{ $c->lay_no }} · {{ $c->date->format('d/m/y') }}</span><span>{{ $b->bundle_no }} · {{ $b->size }} · {{ $b->qty }}</span></div>
    </div>
@endforeach
</div></div></body></html>
