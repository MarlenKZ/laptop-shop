<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopSetting extends Model
{
    protected $fillable = [
        'shop_name',
        'logo_path',
        'description',
        'currency_symbol',
        'phone',
        'whatsapp',
        'telegram',
        'instagram',
        'share_message_template',
    ];
}
