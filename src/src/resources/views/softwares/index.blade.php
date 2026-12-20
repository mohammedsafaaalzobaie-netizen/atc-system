<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>البرامج والتطبيقات | برامجك في مكان واحد</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#000;--panel:#171719;--card:#1c1c1e;--line:#2b2b2e;--text:#f5f5f7;--muted:#96969d;--blue:#2997ff;--blue-hover:#087ce0}
        *{box-sizing:border-box;margin:0;padding:0}
        html{scroll-behavior:smooth}
        body{background:var(--bg);color:var(--text);font-family:'Tajawal',sans-serif;line-height:1.65}
        a{color:inherit;text-decoration:none}
        .topbar{height:72px;background:rgba(17,17,18,.94);border-bottom:1px solid #252527;display:flex;align-items:center;justify-content:space-between;padding:0 max(5%,calc((100% - 1240px)/2));position:sticky;top:0;z-index:20;backdrop-filter:blur(18px)}
        .brand{font-size:20px;font-weight:800;white-space:nowrap}.brand-mark{display:inline-grid;place-items:center;width:30px;height:30px;border-radius:9px;background:linear-gradient(135deg,#43b4ff,#1766e8);margin-left:8px;font-size:16px}
        .nav{display:flex;align-items:center;gap:24px;color:#b6b6bd;font-size:14px}.nav a{transition:color .2s}.nav a:hover{color:var(--blue)}
        .nav .nav-cta{background:#29292c;color:#eee;padding:8px 16px;border-radius:22px}
        .hero{max-width:1050px;margin:auto;text-align:center;padding:78px 20px 55px}.eyebrow{display:inline-flex;align-items:center;gap:8px;color:#8fcaff;background:#10243a;border:1px solid #1d3d5e;padding:5px 13px;border-radius:20px;font-size:13px;margin-bottom:20px}
        .hero h1{font-size:clamp(36px,6vw,68px);line-height:1.2;font-weight:800;letter-spacing:-1px;margin-bottom:18px}.hero h1 span{color:var(--blue)}
        .hero p{color:var(--muted);font-size:clamp(15px,2vw,19px);max-width:670px;margin:0 auto 28px}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:25px;padding:12px 25px;font:700 15px 'Tajawal',sans-serif;cursor:pointer;transition:.2s}
        .btn-primary{background:var(--blue);color:#fff}.btn-primary:hover{background:var(--blue-hover);transform:translateY(-2px)}.btn-muted{background:#333336;color:#eee}.btn-muted:hover{background:#444449}
        .wrap{width:min(1240px,92%);margin:0 auto}.toolbar{background:var(--panel);border:1px solid var(--line);border-radius:22px;padding:18px;display:flex;gap:12px;align-items:center;margin:0 auto 48px;max-width:950px}
        .search{flex:1;position:relative}.search input{width:100%;background:#09090a;border:1px solid #333337;color:#fff;border-radius:15px;padding:14px 45px 14px 16px;font:15px 'Tajawal',sans-serif;outline:none}.search input:focus{border-color:var(--blue)}.search-icon{position:absolute;right:17px;top:50%;transform:translateY(-50%);color:#777}
        .filter{background:#09090a;border:1px solid #333337;color:#ddd;border-radius:15px;padding:13px 15px;font:14px 'Tajawal',sans-serif;min-width:145px;outline:none}.filter:focus{border-color:var(--blue)}
        .section{margin-bottom:65px}.section-head{display:flex;align-items:end;justify-content:space-between;margin-bottom:22px;gap:15px}.section-title{font-size:clamp(24px,3vw,32px);font-weight:800}.section-sub{color:var(--muted);font-size:14px;margin-top:4px}.count{color:#8f8f98;background:#202023;padding:6px 12px;border-radius:20px;font-size:13px;white-space:nowrap}
        .grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}.card{background:var(--card);border:1px solid #262629;border-radius:23px;padding:17px;min-width:0;transition:transform .25s,border-color .25s,box-shadow .25s;display:flex;flex-direction:column}.card:hover{transform:translateY(-5px);border-color:#414146;box-shadow:0 14px 35px #0008}
        .cover{height:155px;border-radius:17px;background:radial-gradient(circle at 50% 35%,#252a32,#09090a 72%);display:grid;place-items:center;margin-bottom:17px;overflow:hidden}.cover img{width:88px;height:88px;object-fit:contain;border-radius:20px}.placeholder{width:82px;height:82px;display:grid;place-items:center;border-radius:23px;background:linear-gradient(140deg,#32b6ff,#1558d9);font-size:35px;font-weight:800;box-shadow:0 10px 35px #1675ff44}
        .card h3{font-size:18px;font-weight:800;margin-bottom:6px;overflow-wrap:anywhere}.desc{font-size:13px;color:var(--muted);line-height:1.8;min-height:48px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
        .meta{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:14px 0 16px;color:#aaa;font-size:12px}.badge{background:#29292d;border:1px solid #35353a;padding:4px 9px;border-radius:12px;white-space:nowrap}.card .btn{width:100%;margin-top:auto;padding:10px 15px;font-size:14px}
        .empty{grid-column:1/-1;text-align:center;padding:55px 20px;background:var(--card);border:1px dashed #3a3a3e;border-radius:22px;color:var(--muted)}.empty strong{display:block;color:#eee;font-size:20px;margin-bottom:7px}
        .pagination{display:flex;justify-content:center;margin-top:32px}.pagination nav{display:flex;gap:7px}.pagination a,.pagination span{background:#202023;border:1px solid #303034;color:#ddd;border-radius:10px;padding:8px 13px}.pagination .active span{background:var(--blue);border-color:var(--blue);color:white}
        .footer{border-top:1px solid #252527;margin-top:75px;padding:28px 15px;text-align:center;color:#777;font-size:13px}.footer strong{color:#aaa}
        @media(max-width:1050px){.grid{grid-template-columns:repeat(3,minmax(0,1fr))}.cover{height:140px}}
        @media(max-width:720px){.topbar{height:auto;min-height:65px;padding:13px 4%;gap:12px;flex-wrap:wrap}.brand{font-size:17px}.nav{gap:13px;font-size:12px}.hero{padding:55px 15px 40px}.toolbar{flex-wrap:wrap}.search{flex-basis:100%}.filter{flex:1;min-width:0}.grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.card{padding:12px;border-radius:18px}.cover{height:115px}.cover img,.placeholder{width:65px;height:65px}.card h3{font-size:16px}.desc{font-size:12px}.section-head{align-items:center}}
        @media(max-width:420px){.grid{grid-template-columns:1fr}.cover{height:150px}.nav{gap:10px}.nav .nav-cta{padding:6px 10px}}
    </style>
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('softwares.index') }}"><span class="brand-mark">✦</span>برامجك في مكان واحد</a>
    <nav class="nav" aria-label="التنقل الرئيسي">
        <a href="{{ route('softwares.index') }}">الرئيسية</a>
        <a href="#programs">تصفح البرامج</a>
        @auth
            @if(auth()->user()->hasRole('Super Admin'))
                <a class="nav-cta" href="{{ route('admin.softwares.index') }}">إدارة البرامج</a>
            @endif
        @endauth
        @guest
            <a class="nav-cta" href="{{ route('login') }}">تسجيل الدخول</a>
        @endguest
    </nav>
</header>

<section class="hero">
    <div class="eyebrow">✦ مكتبة برامجك الرقمية</div>
    <h1>كل ما تحتاجه،<br><span>في مكان واحد.</span></h1>
    <p>اكتشف برامج وتطبيقات متنوعة، تصفّح تفاصيلها واختر ما يناسبك بسهولة.</p>
    <a href="#programs" class="btn btn-primary">استكشف المكتبة <span aria-hidden="true">←</span></a>
</section>

<main class="wrap">
    <div class="toolbar" role="search">
        <label class="search">
            <span class="search-icon" aria-hidden="true">⌕</span>
            <input type="search" id="softwareSearch" placeholder="ابحث باسم البرنامج أو التصنيف أو النظام..." aria-label="البحث عن البرامج">
        </label>
        <select id="categoryFilter" class="filter" aria-label="فلترة حسب التصنيف">
            <option value="">كل التصنيفات</option>
            @foreach($softwares->getCollection()->pluck('category')->filter()->unique()->sort() as $category)
                <option value="{{ mb_strtolower($category) }}">{{ $category }}</option>
            @endforeach
        </select>
        <select id="platformFilter" class="filter" aria-label="فلترة حسب النظام">
            <option value="">كل الأنظمة</option>
            @foreach($softwares->getCollection()->pluck('platform')->filter()->unique()->sort() as $platform)
                <option value="{{ mb_strtolower($platform) }}">{{ $platform }}</option>
            @endforeach
        </select>
    </div>

    @if($featured->count())
        <section class="section">
            <div class="section-head">
                <div><h2 class="section-title">اختيارات مميزة</h2><p class="section-sub">برامج مختارة لتبدأ منها</p></div>
                <span class="count">{{ $featured->count() }} برامج</span>
            </div>
            <div class="grid" id="featuredGrid">
                @foreach($featured as $software)
                    <article class="card software-card" data-search="{{ mb_strtolower($software->name.' '.$software->category.' '.$software->platform.' '.$software->short_description) }}" data-category="{{ mb_strtolower($software->category ?? '') }}" data-platform="{{ mb_strtolower($software->platform ?? '') }}">
                        <a href="{{ route('softwares.show', $software->slug) }}">
                            <div class="cover">
                                @if($software->icon)
                                    <img src="{{ asset('storage/'.$software->icon) }}" alt="{{ $software->name }}" loading="lazy">
                                @else
                                    <div class="placeholder" aria-hidden="true">✦</div>
                                @endif
                            </div>
                            <h3>{{ $software->name }}</h3>
                            <p class="desc">{{ $software->short_description ?: 'اكتشف تفاصيل البرنامج ومعلوماته.' }}</p>
                        </a>
                        <div class="meta"><span class="badge">{{ $software->platform ?: 'متعدد الأنظمة' }}</span><span>{{ $software->category }}</span></div>
                        <a class="btn btn-muted" href="{{ route('softwares.show', $software->slug) }}">عرض التفاصيل <span aria-hidden="true">←</span></a>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="section" id="programs">
        <div class="section-head">
            <div><h2 class="section-title">جميع البرامج</h2><p class="section-sub">تصفح المكتبة وابحث عن البرنامج المناسب</p></div>
            <span class="count" id="visibleCount">{{ $softwares->total() }} برنامج</span>
        </div>
        <div class="grid" id="softwareGrid">
            @forelse($softwares as $software)
                <article class="card software-card" data-search="{{ mb_strtolower($software->name.' '.$software->category.' '.$software->platform.' '.$software->short_description) }}" data-category="{{ mb_strtolower($software->category ?? '') }}" data-platform="{{ mb_strtolower($software->platform ?? '') }}">
                    <a href="{{ route('softwares.show', $software->slug) }}">
                        <div class="cover">
                            @if($software->icon)
                                <img src="{{ asset('storage/'.$software->icon) }}" alt="{{ $software->name }}" loading="lazy">
                            @else
                                <div class="placeholder" aria-hidden="true">✦</div>
                            @endif
                        </div>
                        <h3>{{ $software->name }}</h3>
                        <p class="desc">{{ $software->short_description ?: 'اكتشف تفاصيل البرنامج ومعلوماته.' }}</p>
                    </a>
                    <div class="meta"><span class="badge">{{ $software->platform ?: 'متعدد الأنظمة' }}</span><span>{{ $software->category }}</span></div>
                    <a class="btn btn-muted" href="{{ route('softwares.show', $software->slug) }}">عرض التفاصيل <span aria-hidden="true">←</span></a>
                </article>
            @empty
                <div class="empty"><strong>المكتبة فارغة حالياً</strong>لم تتم إضافة برامج بعد، عُد لاحقاً للاطلاع على الجديد.</div>
            @endforelse
            <div class="empty" id="noResults" hidden><strong>لم نعثر على نتائج</strong>جرّب تغيير كلمات البحث أو الفلاتر.</div>
        </div>
        @if($softwares->hasPages())
            <div class="pagination">{{ $softwares->links() }}</div>
        @endif
    </section>
</main>

<footer class="footer">جميع الحقوق محفوظة © {{ date('Y') }} <strong>برامجك في مكان واحد</strong></footer>

<script>
(() => {
    const search = document.getElementById('softwareSearch');
    const category = document.getElementById('categoryFilter');
    const platform = document.getElementById('platformFilter');
    const cards = [...document.querySelectorAll('#softwareGrid .software-card')];
    const empty = document.getElementById('noResults');
    const count = document.getElementById('visibleCount');
    const normalize = value => (value || '').toLocaleLowerCase('ar').trim();
    function filterCards() {
        const term = normalize(search.value);
        const cat = normalize(category.value);
        const os = normalize(platform.value);
        let visible = 0;
        cards.forEach(card => {
            const matches = normalize(card.dataset.search).includes(term)
                && (!cat || normalize(card.dataset.category) === cat)
                && (!os || normalize(card.dataset.platform) === os);
            card.hidden = !matches;
            if (matches) visible++;
        });
        empty.hidden = visible !== 0;
        count.textContent = visible + (visible === 1 ? ' برنامج' : ' برامج');
    }
    [search, category, platform].forEach(el => el.addEventListener('input', filterCards));
})();
</script>
</body>
</html>
