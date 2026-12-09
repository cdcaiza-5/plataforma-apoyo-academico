<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TokenRevocado extends Model
{
    protected $table = 'tokens_revocados';

    protected $primaryKey = 'jti';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'jti',
        'user_id',
        'expira_en',
    ];

    protected function casts(): array
    {
        return [
            'expira_en' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
