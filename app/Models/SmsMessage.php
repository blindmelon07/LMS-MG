<?php

namespace App\Models;

use App\Enums\SmsStatus;
use App\Enums\SmsType;
use Database\Factories\SmsMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property SmsType $type
 * @property int|null $user_id
 * @property string|null $recipient_type
 * @property int|null $recipient_id
 * @property string $mobile_number
 * @property string $content
 * @property SmsStatus $status
 * @property string|null $gateway_reference
 * @property string|null $fail_reason
 * @property Carbon|null $sent_at
 */
#[Fillable(['type', 'user_id', 'recipient_type', 'recipient_id', 'mobile_number', 'content', 'status', 'gateway_reference', 'fail_reason', 'sent_at'])]
class SmsMessage extends Model
{
    /** @use HasFactory<SmsMessageFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SmsType::class,
            'status' => SmsStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    /**
     * The user who sent the message.
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function recipient(): MorphTo
    {
        return $this->morphTo();
    }
}
