<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Order extends BaseModel
{
    use BelongsToCompany;

    protected $casts = [
        'order_date' => 'date',
        'shipment_date' => 'date',
    ];

    public function style()
    {
        return $this->belongsTo(Style::class);
    }

    public function buyer()
    {
        return $this->belongsTo(Buyer::class);
    }

    public function tnaTemplate()
    {
        return $this->belongsTo(TnaTemplate::class);
    }

    public function breakdowns()
    {
        return $this->hasMany(OrderBreakdown::class);
    }

    public function bomItems()
    {
        return $this->hasMany(BomItem::class);
    }

    public function tnaTasks()
    {
        return $this->hasMany(TnaTask::class);
    }

    public function cuttings()
    {
        return $this->hasMany(Cutting::class);
    }

    public function shipments()
    {
        return $this->hasMany(Shipment::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->po_no.($this->relationLoaded('style') && $this->style ? ' / '.$this->style->style_no : '');
    }

    public function costing()
    {
        return $this->hasOne(Costing::class);
    }

    public function sizes(): array
    {
        return $this->breakdowns->pluck('size')->unique()->values()->all();
    }

    public function colors(): array
    {
        return $this->breakdowns->pluck('color')->unique()->values()->all();
    }
}
