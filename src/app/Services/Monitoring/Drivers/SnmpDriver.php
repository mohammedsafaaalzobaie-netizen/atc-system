<?php

namespace App\Services\Monitoring\Drivers;

use App\Models\Device;
use App\Services\Monitoring\PollResult;
use Throwable;

/**
 * snmp_v1 / snmp_v2c / snmp_v3:
 *  - الحياة: قراءة sysUpTime، فإن لم يردّ الجهاز فهو Offline.
 *  - الترافيك: عدّادات 64-bit (ifHCInOctets / ifHCOutOctets)، وللإصدار v1 أو الأجهزة القديمة 32-bit.
 *  - حالة المنفذ: ifOperStatus. الموارد: hrProcessorLoad و UCD-SNMP (إن وُجدت).
 */
final class SnmpDriver implements PollDriver
{
    private const OID_UPTIME   = '1.3.6.1.2.1.1.3.0';
    private const OID_IF_NAME  = '1.3.6.1.2.1.31.1.1.1.1';
    private const OID_IF_OPER  = '1.3.6.1.2.1.2.2.1.8.';
    private const OID_HC_IN    = '1.3.6.1.2.1.31.1.1.1.6.';
    private const OID_HC_OUT   = '1.3.6.1.2.1.31.1.1.1.10.';
    private const OID_IN       = '1.3.6.1.2.1.2.2.1.10.';
    private const OID_OUT      = '1.3.6.1.2.1.2.2.1.16.';
    private const OID_CPU_LOAD = '1.3.6.1.2.1.25.3.3.1.2';
    private const OID_MEM_TOTAL = '1.3.6.1.4.1.2021.4.5.0';
    private const OID_MEM_AVAIL = '1.3.6.1.4.1.2021.4.6.0';

    public function poll(Device $device): PollResult
    {
        if (! function_exists('snmp2_get')) {
            return PollResult::failed('امتداد PHP snmp غير مثبت في الحاوية');
        }

        if ($device->protocol === 'snmp_v3' && blank($device->snmp_v3_user)) {
            return PollResult::failed('اسم مستخدم SNMP v3 غير مضبوط');
        }

        if ($device->protocol !== 'snmp_v3' && blank($device->snmp_community)) {
            return PollResult::failed('SNMP community غير مضبوط');
        }

        try {
            snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
            snmp_set_quick_print(true);
            snmp_set_oid_output_format(SNMP_OID_OUTPUT_NUMERIC);

            $uptimeRaw = $this->get($device, self::OID_UPTIME);
            if ($uptimeRaw === null) {
                return PollResult::failed('لا يوجد رد SNMP (تحقق من العنوان والمنفذ والـ community أو بيانات v3)');
            }

            $ticks = $this->firstInt($uptimeRaw);
            $uptime = $ticks !== null ? intdiv($ticks, 100) : null;

            [$rx, $tx, $bits, $interfaceUp] = $this->interfaceData($device);

            [$cpu, $memory] = config('monitoring.snmp.collect_resources', true)
                ? $this->resources($device)
                : [null, null];

            return new PollResult(
                online: true,
                cpuUsage: $cpu,
                memoryUsage: $memory,
                uptimeSeconds: $uptime,
                rxOctets: $rx,
                txOctets: $tx,
                counterBits: $bits,
                interfaceName: $device->monitored_interface ?: null,
                interfaceUp: $interfaceUp,
            );
        } catch (Throwable $e) {
            return PollResult::failed('خطأ SNMP: ' . $e->getMessage());
        }
    }

    /** @return array{0: ?int, 1: ?int, 2: int, 3: ?bool} rx, tx, counterBits, interfaceUp */
    private function interfaceData(Device $device): array
    {
        $index = $this->resolveIfIndex($device);

        if ($index === null) {
            return [null, null, 64, null];
        }

        // يُحفظ مع الجهاز عند انتهاء PollDeviceJob، فلا نبحث بالاسم في كل مرة
        $device->interface_index = $index;

        $oper = $this->get($device, self::OID_IF_OPER . $index);
        $interfaceUp = $oper !== null && $this->firstInt($oper) !== null
            ? $this->firstInt($oper) === 1
            : null;

        $rx = $tx = null;
        $bits = 64;

        if ($device->protocol !== 'snmp_v1') {
            $rx = $this->toInt($this->get($device, self::OID_HC_IN . $index));
            $tx = $this->toInt($this->get($device, self::OID_HC_OUT . $index));
        }

        if ($rx === null || $tx === null) {
            // v1 أو جهاز بلا عدّادات 64-bit
            $rx = $this->toInt($this->get($device, self::OID_IN . $index));
            $tx = $this->toInt($this->get($device, self::OID_OUT . $index));
            $bits = 32;
        }

        if ($rx === null || $tx === null) {
            return [null, null, 64, $interfaceUp];
        }

        return [$rx, $tx, $bits, $interfaceUp];
    }

    private function resolveIfIndex(Device $device): ?int
    {
        if ($device->interface_index) {
            return (int) $device->interface_index;
        }

        $name = $device->monitored_interface;
        if (! $name) {
            return null;
        }

        foreach ($this->walk($device, self::OID_IF_NAME) as $oid => $value) {
            if (trim((string) $value, " \"") === $name) {
                return (int) substr($oid, strrpos($oid, '.') + 1);
            }
        }

        return null;
    }

    /** @return array{0: ?float, 1: ?float} cpu%, memory% */
    private function resources(Device $device): array
    {
        $loads = [];
        foreach ($this->walk($device, self::OID_CPU_LOAD) as $value) {
            $int = $this->toInt((string) $value);
            if ($int !== null) {
                $loads[] = $int;
            }
        }
        $cpu = $loads ? round(array_sum($loads) / count($loads), 2) : null;

        $memory = null;
        $total = $this->toInt($this->get($device, self::OID_MEM_TOTAL));
        $avail = $this->toInt($this->get($device, self::OID_MEM_AVAIL));
        if ($total && $avail !== null && $total > 0) {
            $memory = round((($total - $avail) / $total) * 100, 2);
        }

        return [$cpu, $memory];
    }

    /* ------------------------------------------------------------------
     | أدوات الاتصال
     |------------------------------------------------------------------ */

    private function get(Device $device, string $oid): ?string
    {
        $host    = $this->host($device);
        $timeout = (int) config('monitoring.snmp.timeout_us', 1_500_000);
        $retries = (int) config('monitoring.snmp.retries', 1);
        $comm    = (string) $device->snmp_community;

        $value = match ($device->protocol) {
            'snmp_v1'  => @snmpget($host, $comm, $oid, $timeout, $retries),
            'snmp_v2c' => @snmp2_get($host, $comm, $oid, $timeout, $retries),
            'snmp_v3'  => @snmp3_get(...[$host, ...$this->v3Args($device), $oid, $timeout, $retries]),
            default    => false,
        };

        return $value === false ? null : (string) $value;
    }

    /** @return array<string, mixed> oid => value (مصفوفة فارغة عند الفشل) */
    private function walk(Device $device, string $oid): array
    {
        $host    = $this->host($device);
        $timeout = (int) config('monitoring.snmp.timeout_us', 1_500_000);
        $retries = (int) config('monitoring.snmp.retries', 1);
        $comm    = (string) $device->snmp_community;

        $rows = match ($device->protocol) {
            'snmp_v1'  => @snmprealwalk($host, $comm, $oid, $timeout, $retries),
            'snmp_v2c' => @snmp2_real_walk($host, $comm, $oid, $timeout, $retries),
            'snmp_v3'  => @snmp3_real_walk(...[$host, ...$this->v3Args($device), $oid, $timeout, $retries]),
            default    => false,
        };

        return is_array($rows) ? $rows : [];
    }

    private function host(Device $device): string
    {
        $ip = str_contains($device->ip_address, ':') ? "[{$device->ip_address}]" : $device->ip_address;

        return $ip . ':' . (int) $device->snmp_port;
    }

    /** وسائط SNMP v3 بالترتيب الذي تطلبه snmp3_get: المستخدم، المستوى، بروتوكول وكلمة المصادقة، بروتوكول وكلمة التشفير. */
    private function v3Args(Device $device): array
    {
        $auth = (string) $device->snmp_v3_auth_pass;
        $priv = (string) $device->snmp_v3_priv_pass;

        $level = $priv !== '' ? 'authPriv' : ($auth !== '' ? 'authNoPriv' : 'noAuthNoPriv');

        return [
            (string) $device->snmp_v3_user,
            $level,
            strtoupper($device->snmp_v3_auth_protocol ?: 'SHA'),
            $auth,
            strtoupper($device->snmp_v3_priv_protocol ?: 'AES'),
            $priv,
        ];
    }

    /** قيمة صحيحة من نص مثل "123" أو "up(1)" أو "(123456) 0:20:34". */
    private function firstInt(string $raw): ?int
    {
        if (preg_match('/\((\d+)\)|^\s*(\d+)/', $raw, $m)) {
            return (int) ($m[1] !== '' ? $m[1] : $m[2]);
        }

        return null;
    }

    private function toInt(?string $raw): ?int
    {
        $raw = trim((string) $raw);

        return $raw !== '' && ctype_digit($raw) ? (int) $raw : null;
    }
}
