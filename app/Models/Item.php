<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;

class Item extends BaseModel
{
    use BelongsToCompany;

    public function moves()
    {
        return $this->hasMany(StockMove::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->name.($this->code ? ' ('.$this->code.')' : '').' ['.$this->uom.']';
    }

    public function stock(?string $store = null, ?int $orderId = null): float
    {
        $q = $this->moves();
        if ($store) {
            $q->where('store', $store);
        }
        if ($orderId) {
            $q->where('order_id', $orderId);
        }

        return (float) $q->sum('qty');
    }
}
