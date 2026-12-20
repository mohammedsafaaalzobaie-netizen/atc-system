{{-- Printable Wi-Fi card (rendered by mPDF). Text is bilingual on purpose, whatever the interface language. --}}
<html>
<head>
<style>
    body { font-family: dejavusans; color: #1d1d1f; }
    .card { border: 0.6mm solid #d2d2d7; border-radius: 6mm; padding: 9mm 8mm 8mm; text-align: center; }
    .badge { font-size: 11pt; font-weight: bold; color: #0071e3; letter-spacing: 1pt; }
    .lead-ar { font-size: 15pt; font-weight: bold; margin-top: 3mm; }
    .lead-en { font-size: 12pt; color: #515154; margin-top: 1mm; }
    .qr { margin: 6mm 0 5mm; }
    table.info { width: 100%; border-collapse: collapse; }
    table.info td { padding: 3mm 3mm; border-top: 0.3mm solid #e5e5ea; vertical-align: middle; }
    td.label-en { text-align: left; font-size: 9.5pt; color: #6e6e73; width: 30%; }
    td.label-ar { text-align: right; font-size: 10.5pt; color: #6e6e73; width: 30%; }
    td.value { text-align: center; font-size: 15pt; font-weight: bold; font-family: dejavusansmono; }
    .place { margin-top: 5mm; font-size: 9.5pt; color: #6e6e73; }
</style>
</head>
<body>
<div class="card">
    <div class="badge">WI-FI</div>
    <div class="lead-ar" dir="rtl">يرجى مسح الرمز للاتصال بشبكة الواي فاي</div>
    <div class="lead-en">Please scan the code to connect to the Wi-Fi</div>

    <div class="qr">
        <barcode code="{{ $qrText }}" type="QR" size="1.5" error="M" disableborder="1" />
    </div>

    <table class="info">
        <tr>
            <td class="label-en">Network name</td>
            <td class="value" dir="ltr">{{ $wifi->name }}</td>
            <td class="label-ar" dir="rtl">اسم الشبكة</td>
        </tr>
        <tr>
            <td class="label-en">Password</td>
            <td class="value" dir="ltr">{{ $wifi->password !== null && $wifi->password !== '' ? $wifi->password : '—' }}</td>
            <td class="label-ar" dir="rtl">كلمة المرور</td>
        </tr>
    </table>

    @if (! empty($place))
        <div class="place">{{ $place }}</div>
    @endif
</div>
</body>
</html>
