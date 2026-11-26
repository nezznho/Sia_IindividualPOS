<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row per outbound call to a partner system.
 */
class IntegrationLog extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['system', 'method', 'url', 'status_code', 'duration_ms', 'error'];

    public function isSuccess(): bool
    {
        return $this->status_code >= 200 && $this->status_code < 300;
    }
}
