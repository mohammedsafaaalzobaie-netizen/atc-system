{{-- Printable Wi-Fi card (rendered by mPDF): white background, black text. Bilingual on purpose, whatever the interface language. --}}
<html>
<head>
<style>
    body { font-family: dejavusans; color: #111111; background: #ffffff; text-align: center; }
    .icon { margin-bottom: 4mm; }
    .connect { font-size: 15pt; letter-spacing: 0.5pt; }
    .connect-ar { font-size: 12pt; margin-top: 1mm; }
    .rule { width: 14mm; height: 0; border-top: 0.5mm solid #111111; margin: 4mm auto 5mm; }
    .label { font-size: 15pt; font-weight: bold; }
    .label-ar { font-size: 12pt; font-weight: bold; }
    .value { font-size: 13pt; margin: 1mm 0 4mm; }
    .qr { margin: 2mm 0 5mm; }
    .scan { font-size: 9pt; letter-spacing: 0.4pt; }
    .scan-ar { font-size: 10pt; margin-bottom: 1mm; }
    .place { margin-top: 4mm; font-size: 8.5pt; color: #555555; }
</style>
</head>
<body>
    <div class="icon">
        <svg xmlns="http://www.w3.org/2000/svg" width="100" height="75" viewBox="0 0 120 90">
            <path d="M8 34 A74 74 0 0 1 112 34" fill="none" stroke="#111111" stroke-width="11" stroke-linecap="round"/>
            <path d="M27 52 A47 47 0 0 1 93 52" fill="none" stroke="#111111" stroke-width="11" stroke-linecap="round"/>
            <path d="M45 69 A21 21 0 0 1 75 69" fill="none" stroke="#111111" stroke-width="11" stroke-linecap="round"/>
            <circle cx="60" cy="83" r="6.5" fill="#111111"/>
        </svg>
    </div>

    <div class="connect">CONNECT TO WIFI</div>
    <div class="connect-ar" dir="rtl">الاتصال بشبكة الواي فاي</div>
    <div class="rule"></div>

    <div class="label">NETWORK</div>
    <div class="label-ar" dir="rtl">اسم الشبكة</div>
    <div class="value" dir="ltr">{{ $wifi->name }}</div>

    <div class="label">PASSWORD</div>
    <div class="label-ar" dir="rtl">كلمة المرور</div>
    <div class="value" dir="ltr">{{ $wifi->password !== null && $wifi->password !== '' ? $wifi->password : '—' }}</div>

    <div class="qr">
        <barcode code="{{ $qrText }}" type="QR" size="1.5" error="M" disableborder="1" />
    </div>

    <div class="scan-ar" dir="rtl">يرجى مسح الرمز للاتصال بشبكة الواي فاي</div>
    <div class="scan">SCAN THE QR CODE TO CONNECT</div>

    @if (! empty($place))
        <div class="place">{{ $place }}</div>
    @endif
</body>
</html>
