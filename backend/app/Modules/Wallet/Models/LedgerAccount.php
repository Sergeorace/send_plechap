<?php

namespace App\Modules\Wallet\Models;

use Illuminate\Database\Eloquent\Model;

class LedgerAccount extends Model
{
    public const TYPE_ASSET = 'asset';

    public const TYPE_LIABILITY = 'liability';

    public const TYPE_REVENUE = 'revenue';

    public const TYPE_EXPENSE = 'expense';

    protected $fillable = ['code', 'name', 'type'];
}
