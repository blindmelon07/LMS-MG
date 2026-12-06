<?php

namespace App\Models;

use Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $id
 * @property string $name
 * @property string $relationship
 * @property string|null $mobile_number
 * @property bool $sms_consent
 * @property bool $is_verified
 * @property-read Pivot|null $pivot
 */
#[Fillable(['name', 'relationship', 'mobile_number', 'sms_consent', 'is_verified'])]
class Guardian extends Model
{
    /** @use HasFactory<GuardianFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sms_consent' => 'boolean',
            'is_verified' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Learner, $this>
     */
    public function learners(): BelongsToMany
    {
        return $this->belongsToMany(Learner::class)->withPivot('is_primary')->withTimestamps();
    }

    public function canReceiveSms(): bool
    {
        return $this->sms_consent && filled($this->mobile_number);
    }
}
