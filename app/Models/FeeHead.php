<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Database\Factories\FeeHeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class FeeHead extends Model
{
    /** @use HasFactory<FeeHeadFactory> */
    use BelongsToSchool, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (FeeHead $feeHead): void {
            $feeHead->name = trim($feeHead->name);
        });
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(FeeAssignment::class);
    }
}
