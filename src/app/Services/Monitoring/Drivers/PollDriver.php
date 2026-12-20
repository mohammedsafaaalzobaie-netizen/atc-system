<?php

namespace App\Services\Monitoring\Drivers;

use App\Models\Device;
use App\Services\Monitoring\PollResult;

interface PollDriver
{
    /** يفحص الجهاز ويعيد النتيجة دون أن يرمي استثناءً: أي فشل يُعاد كـ PollResult::failed(). */
    public function poll(Device $device): PollResult;
}
