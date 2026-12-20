<?php

namespace App\Console\Commands;

use App\Models\Block;
use App\Models\Company;
use App\Models\DailyReport;
use App\Models\Device;
use App\Models\Room;
use App\Models\Software;
use App\Models\User;
use App\Models\Wifi;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * بيانات تجريبية لمعاينة شكل النظام وهو ممتلئ.
 *
 *   php artisan demo:data seed     إضافة البيانات التجريبية
 *   php artisan demo:data remove   حذف كل ما أضافه أمر seed فقط
 *
 * كل سجل يُضاف يُحفظ رقمه في storage/app/demo-data.json، وأمر remove يحذف
 * هذه الأرقام فقط، فلا تُلمس البيانات الحقيقية أبداً.
 */
class DemoData extends Command
{
    protected $signature = 'demo:data {action : seed أو remove} {--force : بدون سؤال تأكيد}';

    protected $description = 'إضافة أو حذف البيانات التجريبية (المسجّلة في storage/app/demo-data.json)';

    private const MANIFEST = 'demo-data.json';

    private const PASSWORD = 'Demo@12345';

    private array $ids = [];

    private array $files = [];

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'seed' => $this->seed(),
            'remove' => $this->remove(),
            default => $this->fail('الإجراء يجب أن يكون seed أو remove'),
        };
    }

    /* ------------------------------------------------------------------ */

    private function seed(): int
    {
        if (Storage::disk('local')->exists(self::MANIFEST)) {
            $this->components->error('البيانات التجريبية موجودة مسبقاً. احذفها أولاً: php artisan demo:data remove');

            return self::FAILURE;
        }

        mt_srand(20261219);

        try {
            DB::transaction(function () {
                $users = $this->seedUsers();
                [$blocks, $rooms] = $this->seedBlocksAndRooms();
                $companies = $this->seedCompanies();
                $this->seedWifis($blocks, $rooms, $companies);
                $this->seedDevices($blocks, $rooms);
                $this->seedReports($users, $blocks, $companies);
                $this->seedSoftware();
            });
        } catch (\Throwable $e) {
            foreach ($this->files as $f) {
                Storage::disk($f[0])->delete($f[1]);
            }
            throw $e;
        }

        Storage::disk('local')->put(self::MANIFEST, json_encode([
            'created_at' => now()->toDateTimeString(),
            'password_for_demo_users' => self::PASSWORD,
            'ids' => $this->ids,
            'files' => $this->files,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->table(['الجدول', 'العدد'], collect($this->ids)->map(fn ($v, $k) => [$k, count($v)])->values()->all());
        $this->components->info('تمت إضافة البيانات التجريبية. للحذف: php artisan demo:data remove');

        return self::SUCCESS;
    }

    private function remove(): int
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::MANIFEST)) {
            $this->components->warn('لا توجد بيانات تجريبية مسجّلة.');

            return self::SUCCESS;
        }

        $m = json_decode($disk->get(self::MANIFEST), true);
        $ids = $m['ids'] ?? [];

        if (! $this->option('force') && ! $this->confirm('سيتم حذف كل البيانات التجريبية فقط. متابعة؟', true)) {
            return self::SUCCESS;
        }

        $ids['role_has_permissions'] = $ids['roles'] ?? [];

        DB::transaction(function () use ($ids) {
            // الترتيب مهم بسبب المفاتيح الأجنبية
            $order = ['device_traffic_logs', 'device_wifi_ssids', 'daily_reports', 'software', 'wifis', 'devices',
                'rooms', 'blocks', 'companies', 'model_has_roles', 'role_has_permissions', 'roles', 'users'];
            foreach ($order as $table) {
                foreach (array_chunk($ids[$table] ?? [], 500) as $chunk) {
                    match ($table) {
                        'model_has_roles' => DB::table('model_has_roles')->where('model_type', User::class)->whereIn('model_id', $chunk)->delete(),
                        'role_has_permissions' => DB::table('role_has_permissions')->whereIn('role_id', $chunk)->delete(),
                        default => DB::table($table)->whereIn('id', $chunk)->delete(),
                    };
                }
            }
        });

        foreach ($m['files'] ?? [] as [$d, $path]) {
            Storage::disk($d)->delete($path);
        }
        Storage::disk('local')->deleteDirectory('software/files/demo');
        Storage::disk('public')->deleteDirectory('software/icons/demo');

        $disk->delete(self::MANIFEST);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->components->info('تم حذف البيانات التجريبية. البيانات الحقيقية لم تُلمس.');

        return self::SUCCESS;
    }

    /* ------------------------------------------------------------------ */

    private function track(string $table, int $id): int
    {
        $this->ids[$table][] = $id;

        return $id;
    }

    private function pick(array $a)
    {
        return $a[array_rand($a)];
    }

    private function seedUsers(): array
    {
        $people = [
            ['علي حسين الكعبي', 'ali.alkaabi', 'atc'],
            ['زينب كريم العبيدي', 'zainab.obaidi', 'atc'],
            ['Ahmed Jassim', 'ahmed.jassim', 'atc'],
            ['مصطفى عادل الساعدي', 'mustafa.saadi', 'فني شبكات'],
            ['Haider Salman', 'haider.salman', 'فني شبكات'],
            ['سارة محمود التميمي', 'sara.tamimi', 'استقبال'],
            ['Omar Faisal', 'omar.faisal', 'استقبال'],
            ['حسن فاضل المالكي', 'hassan.maliki', 'AMBP'],
        ];

        // أدوار جديدة تجريبية مع صلاحيات (الأدوار الموجودة لا تُعدَّل)
        $newRoles = [
            'فني شبكات' => ['dashboard.view', 'devices.view', 'devices.create', 'devices.edit', 'blocks.view', 'wifi.view', 'companies.view', 'reports.view', 'reports.create', 'softwares.view'],
            'استقبال' => ['dashboard.view', 'blocks.view', 'wifi.view', 'companies.view', 'reports.view', 'reports.create'],
        ];
        foreach ($newRoles as $name => $perms) {
            if (Role::where('name', $name)->exists()) {
                continue;
            }
            $role = Role::create(['name' => $name, 'guard_name' => 'web']);
            $this->track('roles', $role->id);
            $role->syncPermissions(array_values(array_filter($perms, fn ($p) => \Spatie\Permission\Models\Permission::where('name', $p)->exists())));
        }

        $out = [];
        foreach ($people as [$name, $login, $role]) {
            $email = $login.'@demo.atc';
            if (User::where('email', $email)->exists()) {
                continue;
            }
            $u = new User;
            $u->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => now(),
            ])->save();
            $this->track('users', $u->id);
            DB::table('model_has_roles')->insert([
                'role_id' => Role::where('name', $role)->value('id'),
                'model_type' => User::class,
                'model_id' => $u->id,
            ]);
            $this->track('model_has_roles', $u->id);
            $out[] = $u;
        }

        return $out;
    }

    private function seedBlocksAndRooms(): array
    {
        $defs = [
            ['Block D', 'سكن الموظفين - الجهة الشمالية، طابقين', 12],
            ['Block E', 'سكن المهندسين قرب البوابة الرئيسية', 10],
            ['Block F', 'Contractors accommodation – east side', 14],
            ['Block G', 'مباني الإدارة والمكاتب', 8],
            ['VIP Villas', 'فلل كبار الزوار - مدخل خاص', 6],
            ['Block H', 'Catering & laundry staff housing', 10],
        ];

        $roomNotes = [null, null, 'غرفة مزدوجة', 'Single room', 'قرب المطبخ', 'إشارة ضعيفة في الحمام', 'Corner room', 'تم تبديل الراوتر مؤخراً', null, 'غرفة مشرف البلوك'];

        $blocks = [];
        $rooms = [];
        foreach ($defs as $i => [$name, $desc, $count]) {
            $b = Block::create(['name' => $name, 'description' => $desc]);
            $b->created_at = now()->subDays(200 - $i * 15);
            $b->save();
            $this->track('blocks', $b->id);
            $blocks[] = $b;
            for ($r = 1; $r <= $count; $r++) {
                $a = $r * 2 - 1;
                $number = $name === 'VIP Villas' ? 'Villa '.$r : sprintf('%02d-%02d', $a, $a + 1);
                $room = Room::create(['block_id' => $b->id, 'room_number' => $number, 'description' => $this->pick($roomNotes)]);
                $this->track('rooms', $room->id);
                $rooms[$b->id][] = $room;
            }
        }

        return [$blocks, $rooms];
    }

    private function seedCompanies(): array
    {
        $defs = [
            ['Petrofac Iraq', '0780 123 4567', 'مقاول خدمات حفر - 3 مكاتب في Block G'],
            ['شركة الرافدين للمقاولات', '0770 987 6543', 'أعمال مدنية وصيانة المباني'],
            ['Schlumberger (SLB)', '0781 555 0101', 'Wireline & testing team'],
            ['Halliburton', '0782 444 2020', 'Cementing crew – rotation 28/28'],
            ['شركة نفط البصرة', '0790 321 7788', 'ممثلي الشركة المشغلة'],
            ['Al-Burhan Catering', '0771 600 3030', 'خدمات الطعام والمطبخ المركزي'],
            ['Weatherford', '0783 222 9090', null],
            ['شركة الأمن الخاص - حماية', '0772 111 4545', 'فريق الحراسة والبوابات'],
        ];
        $out = [];
        foreach ($defs as [$name, $phone, $desc]) {
            $c = Company::create(['name' => $name, 'phone' => $phone, 'description' => $desc]);
            $this->track('companies', $c->id);
            $out[] = $c;
        }

        return $out;
    }

    private function password(): string
    {
        $words = ['Basra', 'Rumaila', 'Camp', 'Nakheel', 'Shatt', 'Falcon', 'Oasis', 'Majnoon', 'Desert', 'Tigris'];

        return $this->pick($words).'@'.mt_rand(1000, 9999);
    }

    private function seedWifis(array $blocks, array $rooms, array $companies): void
    {
        $notes = [null, null, 'راوتر TP-Link Archer C6', 'Huawei AX3 – ceiling mounted', 'تم تغيير الباسورد بطلب الساكن', 'Mercusys MR70X', 'Signal weak, needs extender', 'راوتر احتياطي في المخزن'];

        foreach ($blocks as $b) {
            foreach ($rooms[$b->id] as $room) {
                if (mt_rand(1, 100) > 85) {
                    continue; // بعض الغرف بدون راوتر
                }
                $short = str_replace(['Block ', 'VIP Villas'], ['', 'VIP'], $b->name);
                $w = Wifi::create([
                    'name' => 'ATC-'.$short.'-'.str_replace(['Villa ', ' '], ['V', ''], $room->room_number),
                    'password' => $this->password(),
                    'block_id' => $b->id,
                    'room_id' => $room->id,
                    'type' => Wifi::INTERNAL,
                    'description' => $this->pick($notes),
                ]);
                $this->track('wifis', $w->id);
            }
        }

        foreach ([['ATC-Guest', 'شبكة الزوار - تغطية الساحة والاستقبال'], ['ATC-Mosque', 'المسجد'], ['ATC-Gym', 'Gym & recreation hall'], ['ATC-Restaurant', 'المطعم المركزي'], ['ATC-Clinic', 'العيادة الطبية']] as [$name, $desc]) {
            $w = Wifi::create(['name' => $name, 'password' => $this->password(), 'type' => Wifi::EXTERNAL, 'description' => $desc]);
            $this->track('wifis', $w->id);
        }

        foreach ($companies as $c) {
            foreach (range(1, mt_rand(1, 3)) as $n) {
                $w = Wifi::create([
                    'name' => (substr(preg_replace('/[^A-Za-z]/', '', $c->name), 0, 10) ?: 'Company'.$c->id).'-Office'.$n,
                    'password' => $this->password(),
                    'company_id' => $c->id,
                    'type' => Wifi::COMPANY,
                    'description' => $n === 1 ? 'المكتب الرئيسي' : 'Meeting room',
                ]);
                $this->track('wifis', $w->id);
            }
        }
    }

    private function seedDevices(array $blocks, array $rooms): void
    {
        // عناوين IP من نطاقات التوثيق (192.0.2.x / 198.51.100.x) حتى لا يُفحص أي جهاز حقيقي.
        // المراقبة متوقفة لكل الأجهزة التجريبية (is_monitoring_enabled = false).
        $defs = [
            ['Core Router - MikroTik CCR', 'router', 'mikrotik_api', 'MikroTik', 'CCR2004-16G-2S+', 'online'],
            ['Backup Router', 'router', 'mikrotik_api', 'MikroTik', 'RB4011iGS+', 'online'],
            ['Core Switch', 'switch', 'snmp_v2c', 'Cisco', 'Catalyst 9300-48P', 'online'],
            ['Switch Block D', 'switch', 'snmp_v2c', 'TP-Link', 'TL-SG3428', 'online'],
            ['Switch Block E', 'switch', 'snmp_v2c', 'TP-Link', 'TL-SG3428', 'warning'],
            ['Switch Block F', 'switch', 'snmp_v2c', 'Ubiquiti', 'USW-Pro-24-PoE', 'online'],
            ['Switch Block G', 'switch', 'snmp_v2c', 'Ubiquiti', 'USW-24-PoE', 'offline'],
            ['AP ساحة الاستقبال', 'access_point', 'snmp_v2c', 'Ubiquiti', 'UniFi U6 Pro', 'online'],
            ['AP المطعم', 'access_point', 'snmp_v2c', 'Ubiquiti', 'UniFi U6 Lite', 'online'],
            ['AP Gym', 'access_point', 'icmp_ping', 'TP-Link', 'EAP245', 'maintenance'],
            ['رابط البلوك F - PTP', 'wireless_link', 'snmp_v1', 'Ubiquiti', 'airFiber 5XHD', 'online'],
            ['Link to Main Gate', 'wireless_link', 'mikrotik_api', 'MikroTik', 'LHG 60G', 'warning'],
            ['OLT الرئيسي', 'olt', 'snmp_v2c', 'Huawei', 'MA5608T', 'online'],
            ['ONU VIP Villa 1', 'onu', 'icmp_ping', 'Huawei', 'HG8245H', 'online'],
            ['Firewall FortiGate', 'firewall', 'snmp_v3', 'Fortinet', 'FortiGate 100F', 'online'],
            ['File Server', 'server', 'ssh', 'Dell', 'PowerEdge R740', 'online'],
            ['Radius / Hotspot Server', 'server', 'rest_api', 'HP', 'ProLiant DL360', 'warning'],
            ['UPS غرفة السيرفرات', 'ups', 'snmp_v1', 'APC', 'Smart-UPS SRT 6kVA', 'online'],
            ['NVR الكاميرات', 'nvr_camera', 'icmp_ping', 'Hikvision', 'DS-7732NI-K4', 'offline'],
            ['Printer Office', 'other', 'icmp_ping', 'HP', 'LaserJet M428', 'maintenance'],
        ];

        $ifaces = ['ether1', 'sfp-sfpplus1', 'GigabitEthernet1/0/1', 'eth0', 'pppoe-out1', 'wlan1', 'bond0'];

        foreach ($defs as $i => [$name, $cat, $proto, $vendor, $model, $status]) {
            $block = $i < 2 ? null : $this->pick($blocks);
            $room = $block ? $this->pick($rooms[$block->id]) : null;
            $ip = $i < 10 ? '192.0.2.'.(10 + $i) : '198.51.100.'.(10 + $i);
            $up = $status !== 'offline';
            $rx = $up ? mt_rand(200_000, 180_000_000) : 0;
            $tx = $up ? (int) ($rx * mt_rand(10, 45) / 100) : 0;
            $seen = $up ? now()->subMinutes(mt_rand(1, 5)) : now()->subHours(mt_rand(3, 72));

            $d = Device::create([
                'name' => $name,
                'hostname' => Str::slug($name ?: 'device').'.camp.local',
                'device_category' => $cat,
                'protocol' => $proto,
                'vendor' => $vendor,
                'model' => $model,
                'serial_number' => strtoupper(Str::random(4)).'-'.mt_rand(100000, 999999),
                'location' => $block ? null : 'غرفة السيرفرات الرئيسية',
                'block_id' => $block?->id,
                'room_id' => $room?->id,
                'latitude' => 30.5 + mt_rand(0, 9999) / 100000,
                'longitude' => 47.3 + mt_rand(0, 9999) / 100000,
                'ip_address' => $ip,
                'subnet_cidr' => preg_replace('/\.\d+$/', '.0/24', $ip),
                'gateway_ip' => preg_replace('/\.\d+$/', '.1', $ip),
                'mac_address' => implode(':', array_map(fn () => sprintf('%02X', mt_rand(0, 255)), range(1, 6))),
                'monitored_interface' => $this->pick($ifaces),
                'interface_index' => mt_rand(1, 24),
                'snmp_community' => in_array($proto, ['snmp_v1', 'snmp_v2c']) ? 'demo-public' : null,
                'username' => in_array($proto, ['mikrotik_api', 'ssh', 'rest_api']) ? 'monitor' : null,
                'password' => in_array($proto, ['mikrotik_api', 'ssh', 'rest_api']) ? 'demo-only' : null,
                'status' => $status,
                'is_monitoring_enabled' => false,
                'check_interval_seconds' => $this->pick([60, 120, 300]),
                'last_ping_ms' => $up ? mt_rand(20, 2500) / 100 : null,
                'cpu_usage' => $up ? mt_rand(2, $status === 'warning' ? 95 : 45) : null,
                'memory_usage' => $up ? mt_rand(15, 85) : null,
                'uptime' => $up ? mt_rand(3600, 90 * 86400) : null,
                'current_rx_bps' => $rx,
                'current_tx_bps' => $tx,
                'last_seen_at' => $seen,
                'last_polled_at' => $seen,
                'consecutive_failures' => $status === 'offline' ? mt_rand(3, 40) : 0,
                'notes' => $this->pick([null, 'بيانات تجريبية', 'Installed by IT team', 'تحت الضمان حتى 2027', 'Check fan noise']),
            ]);
            $this->track('devices', $d->id);

            if (in_array($cat, ['router', 'access_point'])) {
                foreach ([['ATC-Staff', '5GHz', false], ['ATC-Guest', '2.4GHz', true]] as [$ssid, $band, $guest]) {
                    $id = DB::table('device_wifi_ssids')->insertGetId([
                        'device_id' => $d->id, 'ssid_name' => $ssid, 'wifi_password' => encrypt($this->password()),
                        'band' => $band, 'security_type' => 'WPA2-PSK', 'vlan_id' => $guest ? 20 : 10,
                        'is_hidden' => false, 'is_guest' => $guest, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $this->track('device_wifi_ssids', $id);
                }
            }

            // سجل حركة آخر 24 ساعة (كل 30 دقيقة) للأجهزة المتصلة
            if ($up) {
                $rows = [];
                for ($m = 48; $m >= 1; $m--) {
                    $t = now()->subMinutes($m * 30);
                    $wave = 0.55 + 0.45 * sin(($t->hour - 6) / 24 * 2 * M_PI);
                    $rows[] = [
                        'device_id' => $d->id, 'interface_name' => $d->monitored_interface,
                        'rx_bps' => (int) ($rx * $wave * mt_rand(80, 120) / 100),
                        'tx_bps' => (int) ($tx * $wave * mt_rand(80, 120) / 100),
                        'ping_ms' => mt_rand(20, 3000) / 100, 'packet_loss' => mt_rand(0, 100) > 90 ? mt_rand(1, 15) : 0,
                        'recorded_at' => $t,
                    ];
                }
                DB::table('device_traffic_logs')->insert($rows);
                $logIds = DB::table('device_traffic_logs')->where('device_id', $d->id)->pluck('id')->all();
                $this->ids['device_traffic_logs'] = array_merge($this->ids['device_traffic_logs'] ?? [], $logIds);
            }
        }
    }

    private function seedReports(array $users, array $blocks, array $companies): void
    {
        $clients = array_merge(
            array_map(fn ($c) => $c->name, $companies),
            array_map(fn ($b) => $b->name, $blocks),
            ['ATC Baghdad', 'ATC Rumila', 'الإدارة', 'المطعم المركزي', 'العيادة', 'البوابة الرئيسية']
        );

        $content = [
            'complain' => [['الإنترنت مقطوع في الغرفة منذ الصباح', 'تمت إعادة تشغيل الراوتر وتبديل كيبل الشبكة'], ['Slow internet in the evening', 'Changed Wi-Fi channel to 36, speed back to normal'], ['لا يظهر اسم الشبكة', 'الراوتر كان مفصول عن الكهرباء، تم توصيله']],
            'maintenance' => [['تبديل راوتر عاطل', 'تم تركيب راوتر جديد TP-Link وضبط الإعدادات'], ['Switch port flapping', 'Replaced patch cord and cleaned SFP'], ['صيانة دورية لغرفة السيرفرات', 'تنظيف وفحص UPS والتأكد من البطاريات']],
            'order_request' => [['طلب نقطة شبكة إضافية في المكتب', null], ['Request for 2 extra access points', null], ['طلب كيبلات CAT6 عدد 20', null]],
            'setup_supply_service' => [[null, 'تم تجهيز مكتب جديد بـ 4 نقاط شبكة وطابعة'], [null, 'Installed new UniFi AP in meeting room']],
            'income_transaction' => [[null, 'استلام مبلغ اشتراك إنترنت شهري'], [null, 'Payment received for extra bandwidth']],
            'receive_from_atc_baghdad' => [[null, 'استلام 10 راوترات و 2 سويتش من مخزن بغداد'], [null, 'Received spare SFP modules']],
            'handover_delivery_note' => [[null, 'تسليم لابتوب ورقم الشبكة للموظف الجديد'], [null, 'Handover of radio devices to security team']],
            'forward_to_atc_rumila' => [[null, 'إرسال راوترين عاطلين للتصليح'], [null, 'Forwarded faulty UPS battery']],
            'todo' => [[null, 'متابعة تركيب كاميرات البوابة'], [null, 'Renew FortiGate license before end of month']],
            'inform' => [[null, 'انقطاع مخطط للكهرباء يوم الجمعة 6-8 صباحاً'], [null, 'Bandwidth upgrade scheduled tonight']],
            'receive_from' => [[null, 'استلام أجهزة من شركة الرافدين'], [null, 'Received documents from SLB office']],
            'activation' => [[null, 'تفعيل اشتراك إنترنت للغرفة'], [null, 'Activated 20 Mbps package']],
            'upgrade' => [[null, 'ترقية الباقة من 10 إلى 30 ميغا'], [null, 'Upgraded company line to 100 Mbps']],
            'downgrade' => [[null, 'تخفيض الباقة بطلب العميل'], [null, 'Downgraded to 10 Mbps after rotation']],
            'deactivate' => [[null, 'إيقاف اشتراك بسبب انتهاء العقد'], [null, 'Deactivated – employee left camp']],
            'bandwidth_transfer' => [[null, 'نقل 20 ميغا من Block E إلى Block G'], [null, 'Transferred 50 Mbps to VIP Villas']],
        ];
        $types = array_keys(DailyReport::TYPES);
        $notes = [null, null, null, 'تمت المتابعة هاتفياً', 'Customer satisfied', 'بانتظار قطع الغيار', 'Urgent', 'تم الإبلاغ للمشرف'];

        // تقارير موزعة على أيام وأشهر وسنوات: كثيفة في الشهر الحالي، أخف كلما رجعنا للخلف
        $dates = [];
        for ($d = 0; $d < 45; $d++) {
            foreach (range(1, mt_rand(2, 6)) as $_) {
                $dates[] = now()->subDays($d);
            }
        }
        for ($d = 45; $d < 730; $d += mt_rand(2, 6)) {
            foreach (range(1, mt_rand(1, 3)) as $_) {
                $dates[] = now()->subDays($d);
            }
        }

        $rows = [];
        foreach ($dates as $i => $date) {
            // كل الأنواع تظهر على الأقل مرة في آخر أيام
            $type = $i < count($types) ? $types[$i] : $this->pick($types);
            [$problem, $solution] = $this->pick($content[$type]);
            $u = $this->pick($users);
            $at = Carbon::parse($date)->setTime(mt_rand(7, 22), mt_rand(0, 59));
            $rows[] = [
                'report_date' => $at->toDateString(),
                'type' => $type,
                'user_id' => $u->id,
                'employee_name' => $u->name,
                'client_name' => $this->pick($clients),
                'problem' => $problem,
                'solution' => $solution,
                'notes' => $this->pick($notes),
                'created_at' => $at,
                'updated_at' => $at,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            foreach ($chunk as $row) {
                $this->track('daily_reports', DB::table('daily_reports')->insertGetId($row));
            }
        }
    }

    private function seedSoftware(): void
    {
        $defs = [
            ['Microsoft Office 2021', 'برامج الحاسبة', '2021', '3.1 GB', 'Word, Excel, PowerPoint'],
            ['Notepad++', 'برامج الحاسبة', '8.7', '5.4 MB', 'محرر نصوص خفيف'],
            ['Adobe Acrobat Reader', 'برامج الحاسبة', '24.1', '420 MB', 'قارئ ملفات PDF'],
            ['Google Chrome', 'برامج الإنترنت', '131.0', '110 MB', 'متصفح الإنترنت'],
            ['Mozilla Firefox', 'برامج الإنترنت', '133.0', '62 MB', null],
            ['AnyDesk', 'برامج الإنترنت', '8.1', '6.2 MB', 'Remote desktop support'],
            ['Winbox', 'برامج الإنترنت', '3.41', '2.1 MB', 'إدارة أجهزة MikroTik'],
            ['Kaspersky Free', 'الحماية', '21.19', '210 MB', 'مضاد فيروسات'],
            ['Malwarebytes', 'الحماية', '5.2', '280 MB', null],
            ['CCleaner', 'أدوات الصيانة', '6.30', '75 MB', 'تنظيف النظام'],
            ['CrystalDiskInfo', 'أدوات الصيانة', '9.5', '6 MB', 'فحص صحة الهارد'],
            ['Advanced IP Scanner', 'أدوات الصيانة', '2.5', '20 MB', 'فحص الأجهزة على الشبكة'],
            ['7-Zip', 'ضغط الملفات', '24.08', '1.6 MB', 'ضغط وفك الملفات'],
            ['Driver Booster', 'التعريفات', '12.1', '28 MB', 'تحديث التعريفات تلقائياً'],
            ['Intel Wi-Fi Driver', 'التعريفات', '23.90', '45 MB', 'Intel wireless adapters'],
            ['HP Printer Drivers', 'التعريفات', '2024', '150 MB', null],
            ['Macrium Reflect', 'النسخ الاحتياطي', '8.1', '5 MB', 'نسخ احتياطي للأقراص'],
            ['EaseUS Todo Backup', 'النسخ الاحتياطي', '16.0', '120 MB', null],
            ['VLC Media Player', 'الوسائط', '3.0.21', '42 MB', 'مشغل فيديو'],
            ['K-Lite Codec Pack', 'الوسائط', '18.6', '58 MB', null],
            ['GIMP', 'برامج التصميم', '2.10', '260 MB', 'تعديل الصور'],
            ['Inkscape', 'برامج التصميم', '1.4', '120 MB', 'Vector graphics'],
            ['Putty', 'أخرى', '0.82', '3.6 MB', 'SSH client'],
            ['TeamViewer', 'أخرى', '15.60', '78 MB', null],
        ];
        $colors = ['#2563eb', '#16a34a', '#dc2626', '#9333ea', '#ea580c', '#0891b2', '#db2777', '#4b5563'];

        foreach ($defs as $i => [$name, $cat, $ver, $size, $short]) {
            $slug = 'demo-'.Str::slug($name);
            if (Software::where('slug', $slug)->exists()) {
                continue;
            }
            $letters = mb_strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 2));
            $color = $colors[$i % count($colors)];
            $icon = "software/icons/demo/{$slug}.svg";
            Storage::disk('public')->put($icon, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128"><rect width="128" height="128" rx="28" fill="'.$color.'"/><text x="64" y="80" font-family="Arial,sans-serif" font-size="48" font-weight="700" fill="#fff" text-anchor="middle">'.e($letters).'</text></svg>');
            $this->files[] = ['public', $icon];

            $file = "software/files/demo/{$slug}.txt";
            Storage::disk('local')->put($file, "Demo placeholder file for {$name}. This is not the real installer.\n");
            $this->files[] = ['local', $file];

            $s = Software::create([
                'name' => $name,
                'slug' => $slug,
                'short_description' => $short,
                'description' => $short ? $short.' — ملف تجريبي فقط، ليس البرنامج الحقيقي.' : null,
                'version' => $ver,
                'size' => $size,
                'platform' => 'Windows',
                'category' => $cat,
                'icon' => $icon,
                'file_path' => $file,
                'is_featured' => $i % 5 === 0,
                'is_published' => $i !== 9,
                'downloads' => mt_rand(0, 250),
            ]);
            $this->track('software', $s->id);
        }
    }
}
