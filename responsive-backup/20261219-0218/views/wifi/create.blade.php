<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>إضافة شبكة واي فاي</title>

    <style>
        body {
            background: #09090b;
            color: white;
            font-family: Tahoma, Arial;
            margin: 0;
        }

        .container {
            max-width: 650px;
            margin: 50px auto;
            padding: 30px;
            background: #18181b;
            border: 1px solid #27272a;
            border-radius: 22px;
        }

        h1 {
            text-align: center;
        }

        label {
            display: block;
            margin-top: 20px;
        }

        input, select, textarea {
            width: 100%;
            padding: 14px;
            margin-top: 10px;
            background: #27272a;
            color: white;
            border: 1px solid #3f3f46;
            border-radius: 12px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 15px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
        }

        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #60a5fa;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>📡 إضافة شبكة واي فاي</h1>

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <p style="color:#f87171">{{ $error }}</p>
        @endforeach
    @endif

    <form action="{{ route('wifis.store') }}" method="POST">

        @csrf

        <label>اسم شبكة الواي فاي</label>

        <input type="text" name="name" required>

        <label>كلمة المرور</label>

        <input type="text" name="password" required>

        <label>نوع الشبكة</label>

        <select name="type" required>
            <option value="internal">واي فاي داخلي</option>
            <option value="external">واي فاي خارجي</option>
        </select>

        <label>البلوك</label>

        <select name="block_id" required>
            <option value="">اختر البلوك</option>

            @foreach ($blocks as $block)
                <option value="{{ $block->id }}"
                    {{ request('block_id') == $block->id ? 'selected' : '' }}>
                    {{ $block->name }}
                </option>
            @endforeach

        </select>

        <label>الغرفة</label>

        <select name="room_id">
            <option value="">بدون غرفة</option>

            @foreach ($rooms as $room)
                <option value="{{ $room->id }}">
                    {{ $room->room_number }}
                </option>
            @endforeach
        </select>

        <label>شركة الإنترنت</label>

        <select name="company_id">
            <option value="">اختر الشركة</option>

            @foreach ($companies as $company)
                <option value="{{ $company->id }}">
                    {{ $company->name }}
                </option>
            @endforeach
        </select>

        <label>ملاحظات</label>

        <textarea name="description" rows="4"></textarea>

        <button type="submit">حفظ شبكة الواي فاي</button>

    </form>

    <a href="{{ route('blocks.index') }}">العودة إلى البلوكات</a>

</div>

</body>
</html>