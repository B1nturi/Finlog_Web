<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'price',
        'billing_interval',
        'description',
        'max_accounts',
        'max_transactions_per_month',
        'max_contacts',
        'max_categories',
        'has_export_import',
        'has_attachments',
        'has_advanced_analytics',
        'badge_color',
        'is_active',
        'is_popular',
        'sort_order',
        'features',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'features' => 'array',
            'max_accounts' => 'integer',
            'max_transactions_per_month' => 'integer',
            'max_contacts' => 'integer',
            'max_categories' => 'integer',
            'has_export_import' => 'boolean',
            'has_attachments' => 'boolean',
            'has_advanced_analytics' => 'boolean',
            'is_active' => 'boolean',
            'is_popular' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0;
    }

    public function isUnlimited(string $field): bool
    {
        return is_null($this->{$field}) || $this->{$field} < 0;
    }

    public function getLimit(string $field): ?int
    {
        return $this->{$field};
    }
}
