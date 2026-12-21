<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RulePack extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'version',
        'category',
        'description',
        'required_proofs',
        'rules',
        'escalation_ladder',
        'sla_days',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'required_proofs' => 'array',
            'rules' => 'array',
            'escalation_ladder' => 'array',
            'sla_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function disputeCases(): HasMany
    {
        return $this->hasMany(DisputeCase::class, 'rule_pack_slug', 'slug');
    }
}
