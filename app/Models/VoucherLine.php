<?php

namespace App\Models;

class VoucherLine extends PlainModel
{
    public $timestamps = false;

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function accountHead()
    {
        return $this->belongsTo(AccountHead::class);
    }
}
