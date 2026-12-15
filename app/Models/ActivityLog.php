<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['action', 'part_number', 'part_name', 'detail', 'user_id'];

    public static function record(string $action, ?string $partNumber, ?string $partName = null, ?string $detail = null): self
    {
        return static::create([
            'action'      => $action,
            'part_number' => $partNumber,
            'part_name'   => $partName,
            'detail'      => $detail,
            'user_id'     => auth()->id(),
        ]);
    }
}
