<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'proposal_id',
        'title',
        'description',
        'estimated_cost',
        'status',
        'payment_id',
        'reviewer_notes',
    ];

    protected $casts = [
        'estimated_cost' => 'float',
    ];

    public function proposal()
    {
        return $this->belongsTo(Proposal::class);
    }
}