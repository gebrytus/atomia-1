<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'code', 'timezone', 'dispatch_time', 'pull_ahead_cutoff_time',
    'report_deadline_time', 'dispute_window_hours', 'is_active',
])]
class Company extends Model
{
    use HasFactory;

    /** Return the branches assigned to the company.
     *
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /** Return the departments assigned to the company.
     *
     * @return HasMany<Department, $this>
     */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /** Cast stored company policy values to their API types.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'dispute_window_hours' => 'integer',
        ];
    }
}
