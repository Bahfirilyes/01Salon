<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PushSubscription extends Model
{
    protected $fillable = ['subscriber_type', 'subscriber_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth'];

    public function subscriber(): MorphTo
    {
        return $this->morphTo();
    }
}
