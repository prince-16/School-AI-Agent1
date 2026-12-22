<?php

namespace App\Actions\Fees;

use App\Exceptions\SchoolRuleException;
use App\Models\FeeHead;
use App\Models\School;
use App\Services\SchoolContext;

class SaveFeeHead
{
    /**
     * @param  array{name: string}  $attributes
     */
    public function handle(School $school, array $attributes): FeeHead
    {
        return app(SchoolContext::class)->forSchool($school, function () use ($school, $attributes): FeeHead {
            $name = trim($attributes['name']);

            if (FeeHead::query()->where('name', $name)->exists()) {
                throw new SchoolRuleException('This fee head already exists.');
            }

            $feeHead = new FeeHead;
            $feeHead->school_id = $school->id;
            $feeHead->name = $name;
            $feeHead->save();

            return $feeHead->refresh();
        });
    }
}
