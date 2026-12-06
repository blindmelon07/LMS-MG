<?php

namespace App\Enums;

enum SmsStatus: string
{
    case Queued = 'queued';
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
}
