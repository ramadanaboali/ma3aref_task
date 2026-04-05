@extends('layouts.app', ['title' => 'الإعدادات'])

@section('content')
<header class="app-mini-header">
    <div class="container py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <a class="app-hero-brand" href="{{ route('home') }}">
                <i class="bi bi-youtube" aria-hidden="true"></i>
                <span>YouTube Course Scraper</span>
            </a>
            <div class="d-flex gap-2">
                <a href="{{ route('home') }}" class="btn btn-sm btn-outline-light">الرئيسية</a>
            </div>
        </div>
    </div>
</header>

<div class="container py-4 py-lg-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="h4 fw-bold mb-2">الإعدادات</h1>
            <p class="text-muted small mb-4">مفتاحان فقط: <strong>Groq</strong> لتوليد عناوين الدورات، و<strong>YouTube</strong> للبحث وحفظ القوائم. القيم المحفوظة هنا تتقدّم على ملف البيئة إن وُجدت. لاستبدال مفتاح: الصق الجديد واضغط حفظ؛ خيار «مسح» يُستخدم فقط لإزالة المفتاح من التطبيق والاعتماد على البيئة.</p>

            @if (session('status'))
                <div class="alert alert-success rounded-3">{{ session('status') }}</div>
            @endif

            <form method="post" action="{{ route('settings.update') }}" class="card app-settings-card border-0">
                @csrf
                <div class="card-body p-4">
                    <div class="mb-4">
                        <label class="form-label fw-semibold d-flex justify-content-between align-items-center">
                            <span>مفتاح Groq</span>
                            <span class="badge {{ $groqSource === 'database' ? 'text-bg-danger' : 'text-bg-secondary' }} small">
                                {{ $groqSource === 'database' ? 'محفوظ' : 'من البيئة' }}
                            </span>
                        </label>
                        <input type="password" name="groq_api_key" class="form-control font-monospace rounded-3" autocomplete="off"
                               placeholder="{{ $hasStoredGroq ? '•••• محفوظ — اكتب مفتاحاً جديداً للاستبدال' : 'الصق مفتاح Groq' }}">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="clear_groq" value="1" id="clear_groq">
                            <label class="form-check-label small text-muted" for="clear_groq">مسح المفتاح المحفوظ</label>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm mt-2 rounded-3" id="test-groq">اختبار الاتصال</button>
                        <div id="groq-test-result" class="small mt-2 text-muted"></div>
                    </div>

                    <hr class="my-4">

                    <div class="mb-0">
                        <label class="form-label fw-semibold d-flex justify-content-between align-items-center">
                            <span>مفتاح YouTube Data API</span>
                            <span class="badge {{ $youtubeSource === 'database' ? 'text-bg-danger' : 'text-bg-secondary' }} small">
                                {{ $youtubeSource === 'database' ? 'محفوظ' : 'من البيئة' }}
                            </span>
                        </label>
                        <input type="password" name="youtube_api_key" class="form-control font-monospace rounded-3" autocomplete="off"
                               placeholder="{{ $hasStoredYoutube ? '•••• محفوظ — اكتب مفتاحاً جديداً للاستبدال' : 'من Google Cloud Console' }}">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="clear_youtube" value="1" id="clear_youtube">
                            <label class="form-check-label small text-muted" for="clear_youtube">مسح المفتاح المحفوظ</label>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm mt-2 rounded-3" id="test-youtube">اختبار الاتصال</button>
                        <div id="youtube-test-result" class="small mt-2 text-muted"></div>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-0 pt-0 px-4 pb-4">
                    <button type="submit" class="btn btn-primary app-btn-save text-white">حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function bindTest(btnId, url, fieldName, outId) {
        document.getElementById(btnId).addEventListener('click', async function () {
            const out = document.getElementById(outId);
            const input = document.querySelector('[name="' + fieldName + '"]');
            out.textContent = 'جاري التحقق…';
            out.className = 'small mt-2 text-muted';
            try {
                const body = {};
                if (input && input.value.trim() !== '') {
                    body[fieldName] = input.value;
                }
                const res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(body),
                });
                const data = await res.json().catch(() => ({}));
                out.className = 'small mt-2 ' + (data.ok ? 'text-success' : 'text-danger');
                out.textContent = data.message || (data.ok ? 'تم' : 'تعذّر التحقق');
            } catch (e) {
                out.className = 'small mt-2 text-danger';
                out.textContent = 'تعذّر الاتصال بالخادم.';
            }
        });
    }

    bindTest('test-groq', '{{ route('settings.test.groq') }}', 'groq_api_key', 'groq-test-result');
    bindTest('test-youtube', '{{ route('settings.test.youtube') }}', 'youtube_api_key', 'youtube-test-result');
})();
</script>
@endpush
