{{-- Printable Wi-Fi card on A4 (rendered by mPDF): white background, black text, Inter + Noto Sans Arabic. Bilingual on purpose, whatever the interface language. --}}
<html><head><style>
    body { font-family: inter; color: #1d1d1f; background: #ffffff; text-align: center; line-height: 1.25; }
    .ar { font-family: notoarabic; line-height: 1.2; }
    .icon { margin-top: 0; margin-bottom: 6mm; }
    .connect { font-family: interlight; font-size: 30pt; letter-spacing: 1pt; }
    .connect-ar { font-size: 20pt; margin-top: 2mm; color: #3a3a3c; }
    .rule { width: 24mm; height: 0; border-top: 0.8mm solid #1d1d1f; margin: 7mm auto 8mm; }
    .label { font-size: 26pt; font-weight: bold; letter-spacing: 0.5pt; }
    .label-ar { font-size: 18pt; font-weight: bold; color: #3a3a3c; }
    .value { font-size: 22pt; margin: 1mm 0 6mm; }
    .qr { margin: 2mm 0 7mm; }
    .scan-ar { font-size: 15pt; margin-bottom: 2mm; color: #3a3a3c; }
    .scan { font-size: 13pt; letter-spacing: 1pt; }
    .place { margin-top: 8mm; font-size: 12pt; color: #6e6e73; }
</style></head><body>
    <div class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="170" height="128" viewBox="0 0 120 90">
        <path d="M8 34 A74 74 0 0 1 112 34" fill="none" stroke="#1d1d1f" stroke-width="11" stroke-linecap="round"/>
        <path d="M27 52 A47 47 0 0 1 93 52" fill="none" stroke="#1d1d1f" stroke-width="11" stroke-linecap="round"/>
        <path d="M45 69 A21 21 0 0 1 75 69" fill="none" stroke="#1d1d1f" stroke-width="11" stroke-linecap="round"/>
        <circle cx="60" cy="83" r="6.5" fill="#1d1d1f"/></svg></div>
    <div class="connect">CONNECT TO WIFI</div>
    <div class="connect-ar ar" dir="rtl">الاتصال بشبكة الواي فاي</div>
    <div class="rule"></div>
    <div class="label">NETWORK</div>
    <div class="label-ar ar" dir="rtl">اسم الشبكة</div>
    <div class="value" dir="ltr">{{ $wifi->name }}</div>
    <div class="label">PASSWORD</div>
    <div class="label-ar ar" dir="rtl">كلمة المرور</div>
    <div class="value" dir="ltr">{{ $wifi->password !== null && $wifi->password !== '' ? $wifi->password : '—' }}</div>
    <div class="qr"><barcode code="{{ $qrText }}" type="QR" size="2.2" error="M" disableborder="1" /></div>
    <div class="scan-ar ar" dir="rtl">يرجى مسح الرمز للاتصال بشبكة الواي فاي</div>
    <div class="scan">SCAN THE QR CODE TO CONNECT</div>
    @if (! empty($place))<div class="place">{{ $place }}</div>@endif
</body></html>
