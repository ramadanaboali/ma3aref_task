@extends('layouts.app', ['title' => 'جمع الدورات من يوتيوب'])

@section('content')
<header class="app-hero">
    <div class="container">
        <div class="app-hero-top">
            <a class="app-hero-brand" href="{{ route('home') }}">
                <i class="bi bi-youtube" aria-hidden="true"></i>
                <span>YouTube Course Scraper</span>
            </a>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <p class="app-hero-tagline mb-0">أداة جمع الدورات التعليمية</p>
                <a href="{{ route('settings.edit') }}" class="link-light link-underline-opacity-25 link-underline-opacity-100-hover small">الإعدادات</a>
            </div>
        </div>
        <div class="app-hero-center">
            <h1>جمع الدورات التعليمية من يوتيوب</h1>
            <p>يولّد النظام عناوين دورات ذكية لكل تصنيف، ثم يبحث في يوتيوب ويحفظ قوائم التشغيل الملائمة تلقائياً.</p>
        </div>
    </div>
</header>

<div class="app-hero-stage">
    <div class="container">
        <div class="card app-float-card">
            <div class="card-body p-4 p-lg-5">
                <div class="row g-4 align-items-stretch">
                    <div class="col-lg-8">
                        <label for="categories" class="form-label">أدخل التصنيفات (كل تصنيف في سطر جديد)</label>
                        <textarea class="form-control app-categories-input" id="categories" rows="9" placeholder="التسويق الالكتروني&#10;البرمجة&#10;التصميم الجرافيكي">{{ old('categories') }}</textarea>
                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" id="regenerate-titles" value="1">
                            <label class="form-check-label small text-muted" for="regenerate-titles">إعادة توليد العناوين بالذكاء الاصطناعي (تجاهل العناوين المحفوظة لهذا التصنيف)</label>
                        </div>
                        <div id="fetch-alert" class="alert app-fetch-alert mt-3 d-none" role="alert"></div>
                    </div>
                    <div class="col-lg-4 d-flex flex-column gap-2">
                        <button type="button" class="app-btn-start" id="btn-fetch">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                            <span class="btn-label">ابدأ الجمع</span>
                            <span class="spinner-border spinner-border-sm d-none" id="btn-spinner" role="status" aria-hidden="true"></span>
                        </button>
                        <button type="button" class="app-btn-stop" id="btn-stop" disabled>
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                            إيقاف
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <section class="mt-5 pt-2">
            <div class="app-results-head">
                <h2 class="app-results-title">الدورات المكتشفة</h2>
                <p class="app-results-stats">
                    @if ($totalPlaylists > 0)
                        تم العثور على <strong>{{ $totalPlaylists }}</strong> دورة
                        @if ($totalCategories > 0)
                            في <strong>{{ $totalCategories }}</strong> {{ $totalCategories === 1 ? 'تصنيف' : 'تصنيفات' }}
                        @endif
                    @else
                        لا توجد دورات محفوظة بعد. ابدأ الجمع بعد إدخال التصنيفات.
                    @endif
                </p>
                @if ($totalPlaylists > 0)
                    <p class="small text-muted mb-0 mt-2">
                        المدة على البطاقة = مجموع مدة الفيديوهات؛ «المشاهدات» = مجموع مشاهدات تلك الفيديوهات (ليست رقم مشاهدات القائمة نفسها — لا يُعرَض في API).
                    </p>
                @endif
            </div>

            @if ($categories->isNotEmpty())
                <div class="app-filter-pills">
                    <a href="{{ route('home') }}"
                       class="{{ $filterCategory === '' ? 'app-pill-active' : 'app-pill-inactive' }}">
                        الكل ({{ $totalPlaylists }})
                    </a>
                    @foreach ($categories as $cat)
                        <a href="{{ route('home', ['category' => $cat]) }}"
                           class="{{ $filterCategory === $cat ? 'app-pill-active' : 'app-pill-inactive' }}">
                            {{ $cat }} ({{ $categoryCounts[$cat] ?? 0 }})
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($playlists->isEmpty())
                <div class="app-empty-state">
                    <p class="mb-0">لا توجد قوائم تشغيل بعد. أدخل التصنيفات واضغط <strong>ابدأ الجمع</strong>.</p>
                </div>
            @else
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-4 app-course-grid">
                    @foreach ($playlists as $playlist)
                        <div class="col">
                            <article class="course-card">
                                <div class="course-card-thumb">
                                    <a href="https://www.youtube.com/playlist?list={{ $playlist->youtube_playlist_id }}" target="_blank" rel="noopener" class="d-block h-100">
                                        @if ($playlist->thumbnail_url)
                                            <img src="{{ $playlist->thumbnail_url }}" alt="">
                                        @endif
                                    </a>
                                    @if ($playlist->item_count !== null)
                                        <span class="course-badge-lesson">{{ number_format($playlist->item_count) }} درس</span>
                                    @endif
                                    @if ($playlist->durationLabel())
                                        <span class="course-badge-duration" title="{{ $playlist->metrics_truncated ? 'تقديري: أول '.\App\Services\YoutubePlaylistService::MAX_VIDEOS_FOR_METRICS.' فيديو كحد أقصى. ' : '' }}مجموع مدة الفيديوهات داخل القائمة">
                                            {{ $playlist->durationLabel() }}
                                        </span>
                                    @endif
                                </div>
                                <div class="course-card-body">
                                    <h3 class="course-card-title">
                                        <a href="https://www.youtube.com/playlist?list={{ $playlist->youtube_playlist_id }}" target="_blank" rel="noopener">
                                            {{ $playlist->title }}
                                        </a>
                                    </h3>
                                    <div class="course-card-channel">
                                        <i class="bi bi-person-fill" aria-hidden="true"></i>
                                        <span>{{ $playlist->channel_name ?: 'قناة يوتيوب' }}</span>
                                    </div>
                                    @if ($playlist->avgMinutesPerLesson())
                                        <div class="course-card-hint">
                                            <i class="bi bi-speedometer2" aria-hidden="true"></i>
                                            متوسط {{ $playlist->avgMinutesPerLesson() }} دقيقة لكل درس
                                        </div>
                                    @endif
                                    <div class="course-card-footer">
                                        <span class="course-pill-category">{{ $playlist->category }}</span>
                                        @if ($playlist->viewsLabel())
                                            <span class="course-card-views" title="مجموع مشاهدات الفيديوهات داخل القائمة (ليست مشاهدات القائمة كوحدة في YouTube)">{{ $playlist->viewsLabel() }}</span>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>

                {{ $playlists->onEachSide(1)->links('vendor.pagination.bootstrap-5') }}
            @endif
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const btnFetch = document.getElementById('btn-fetch');
    const btnStop = document.getElementById('btn-stop');
    const spinner = document.getElementById('btn-spinner');
    const alertEl = document.getElementById('fetch-alert');
    let abortController = null;

    function setLoading(loading) {
        btnFetch.disabled = loading;
        btnStop.disabled = !loading;
        spinner.classList.toggle('d-none', !loading);
    }

    btnStop.addEventListener('click', function () {
        if (abortController) {
            abortController.abort();
        }
    });

    btnFetch.addEventListener('click', async function () {
        const categories = document.getElementById('categories').value;
        alertEl.classList.add('d-none');
        alertEl.replaceChildren();
        abortController = new AbortController();
        setLoading(true);

        let fetchTimedOut = false;
        const timeoutMs = 20 * 60 * 1000;
        const timeoutId = setTimeout(function () {
            fetchTimedOut = true;
            abortController.abort();
        }, timeoutMs);

        function formatLaravelError(data) {
            if (data.message && typeof data.message === 'string') {
                const m = data.message;
                if (m.indexOf('invalid_api_key') !== -1 || m.indexOf('Incorrect API key') !== -1) {
                    return 'مفتاح توليد العناوين غير صالح. راجع الإعدادات.';
                }
                if (m.length < 400 && m.indexOf('{') === -1) {
                    return m;
                }
            }
            if (data.errors && typeof data.errors === 'object') {
                const msgs = [];
                for (const k of Object.keys(data.errors)) {
                    const arr = data.errors[k];
                    if (Array.isArray(arr)) {
                        msgs.push(...arr);
                    }
                }
                if (msgs.length) {
                    return msgs.join(' ');
                }
            }
            return 'تعذّر إكمال الطلب. راجع الاتصال أو الإعدادات.';
        }

        try {
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const res = await fetch('{{ route('fetch') }}', {
                method: 'POST',
                credentials: 'same-origin',
                signal: abortController.signal,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    categories,
                    regenerate_titles: document.getElementById('regenerate-titles')?.checked === true,
                }),
            });
            const data = await res.json().catch(function () { return {}; });

            alertEl.classList.remove('d-none', 'alert-success', 'alert-danger', 'alert-warning');
            if (!res.ok) {
                alertEl.classList.add('alert-danger');
                alertEl.textContent = formatLaravelError(data) || ('HTTP ' + res.status);
                return;
            }
            const s = data.stats && typeof data.stats === 'object' ? data.stats : {};
            alertEl.classList.add('alert-success');
            const lines = [];
            lines.push('تم الجمع بنجاح.');
            lines.push('التصنيفات: ' + (s.categories != null ? s.categories : 0));
            lines.push('العناوين المُعالجة: ' + (s.titles_generated != null ? s.titles_generated : 0));
            lines.push('قوائم جديدة: ' + (s.playlists_created != null ? s.playlists_created : 0));
            lines.push('تكرار لم يُضف: ' + (s.duplicates_skipped != null ? s.duplicates_skipped : 0));
            if ((s.categories_used_cached_titles || 0) > 0) {
                lines.push('تصنيفات استخدمت عناويناً محفوظة مسبقاً: ' + s.categories_used_cached_titles);
            }
            if ((s.categories_called_ai_for_titles || 0) > 0) {
                lines.push('تصنيفات طُلب فيها توليد عناوين جديدة: ' + s.categories_called_ai_for_titles);
            }
            const main = document.createElement('div');
            main.textContent = lines.join(' ');
            alertEl.appendChild(main);
            if (s.errors && s.errors.length) {
                const err = document.createElement('div');
                err.className = 'small text-danger mt-2';
                err.setAttribute('role', 'status');
                err.textContent = s.errors.join(' ');
                alertEl.appendChild(err);
            }
            window.setTimeout(function () {
                window.location.reload();
            }, 450);
        } catch (e) {
            alertEl.classList.remove('d-none', 'alert-success', 'alert-danger');
            if (e && e.name === 'AbortError') {
                alertEl.classList.add(fetchTimedOut ? 'alert-danger' : 'alert-warning');
                alertEl.textContent = fetchTimedOut
                    ? 'انتهت مهلة الانتظار (' + (timeoutMs / 60000) + ' دقيقة). العملية طويلة — جرّب تصنيفاً واحداً أو زد المهلة في إعدادات الخادم.'
                    : 'تم الإيقاف.';
                return;
            }
            alertEl.classList.add('alert-danger');
            const msg = (e && e.message) ? String(e.message) : '';
            if (msg.includes('Failed to fetch') || msg.includes('NetworkError')) {
                alertEl.textContent = 'تعذّر الاتصال بالخادم. تأكد أنك على نفس الموقع وجرّب تحديث الصفحة.';
            } else {
                alertEl.textContent = 'حدث خطأ غير متوقع. حاول مجدداً.';
            }
        } finally {
            clearTimeout(timeoutId);
            setLoading(false);
            abortController = null;
        }
    });
})();
</script>
@endpush
