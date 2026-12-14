{{-- Interactive Guided Tour Spotlight & First-Time Prompt (Default English) --}}
<div id="fl-tour-root" class="hidden" aria-live="polite">
    {{-- Click-blocker backdrop --}}
    <div id="fl-tour-backdrop" class="fixed inset-0 z-[9990] bg-transparent"></div>

    {{-- Spotlight cutout frame --}}
    <div id="fl-tour-spotlight"
         class="fixed z-[9991] rounded-2xl pointer-events-none transition-all duration-300 ease-out"
         style="box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.58); border: 2px solid #3b82f6;"></div>

    {{-- Popover Card --}}
    <div id="fl-tour-card"
         role="dialog" aria-modal="true" aria-labelledby="fl-tour-title"
         class="fixed z-[9992] w-[320px] sm:w-[360px] max-w-[calc(100vw-24px)] rounded-2xl bg-white dark:bg-gray-900 border border-slate-200 dark:border-gray-700 shadow-2xl p-5 transition-all duration-200">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span id="fl-tour-step-badge"
                  class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-blue-50 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 text-[11px] font-bold">
                Step 1 of 5
            </span>
            <button type="button" id="fl-tour-close"
                    class="p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-gray-800 transition-colors cursor-pointer"
                    title="Close tour">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <h3 id="fl-tour-title" class="text-base font-bold text-slate-900 dark:text-white leading-snug"></h3>
        <p id="fl-tour-desc" class="text-xs sm:text-[13px] text-slate-600 dark:text-slate-300 mt-1.5 leading-relaxed"></p>

        {{-- Progress bar --}}
        <div class="mt-4 w-full h-1.5 rounded-full bg-slate-100 dark:bg-gray-800 overflow-hidden">
            <div id="fl-tour-progress" class="h-full bg-blue-600 rounded-full transition-all duration-300" style="width: 20%"></div>
        </div>

        <div class="mt-4 flex items-center justify-between gap-2">
            <button type="button" id="fl-tour-skip"
                    class="text-xs font-medium text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors cursor-pointer">
                Skip tour
            </button>
            <div class="flex items-center gap-2">
                <button type="button" id="fl-tour-prev"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-gray-800 hover:bg-slate-200 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                    Back
                </button>
                <button type="button" id="fl-tour-next"
                        class="px-4 py-1.5 rounded-xl text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 transition-colors shadow-xs cursor-pointer">
                    Next
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Gentle First-Time Welcome Banner (Dashboard only, shown once until dismissed/completed) --}}
@if(request()->routeIs('dashboard'))
<div id="fl-tour-welcome"
     x-data="{
         show: false,
         init() {
             if (localStorage.getItem('flovig_tour_done') !== '1' && localStorage.getItem('flovig_tour_prompt_dismissed') !== '1') {
                 setTimeout(() => { this.show = true; }, 1200);
             }
         },
         start() {
             this.show = false;
             localStorage.setItem('flovig_tour_prompt_dismissed', '1');
             window.startFlovigTour();
         },
         dismiss() {
             this.show = false;
             localStorage.setItem('flovig_tour_prompt_dismissed', '1');
         }
     }"
     x-show="show"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-3"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 translate-y-3"
     class="fixed bottom-5 left-5 z-[9980] max-w-sm rounded-2xl bg-slate-900 text-white border border-slate-700/80 shadow-2xl px-4 py-3.5 flex items-start gap-3">
    <div class="w-9 h-9 rounded-xl bg-blue-600/20 text-blue-400 flex items-center justify-center shrink-0 mt-0.5">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
    </div>
    <div class="flex-1 min-w-0">
        <p class="text-xs font-bold text-white">New to Flovig?</p>
        <p class="text-[11.5px] text-slate-300 mt-0.5 leading-snug">Take a quick 30-second tour to learn the essentials.</p>
        <div class="mt-2.5 flex items-center gap-2">
            <button type="button" @click="start()"
                    class="px-3 py-1 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-[11px] font-semibold transition-colors cursor-pointer">
                Start Tour
            </button>
            <button type="button" @click="dismiss()"
                    class="px-2.5 py-1 rounded-lg text-slate-400 hover:text-white text-[11px] font-medium transition-colors cursor-pointer">
                Not now
            </button>
        </div>
    </div>
</div>
@endif

<script>
(function () {
    const DEFAULT_STEPS = [
        {
            key: 'sidebar-main',
            title: 'Main Navigation',
            desc: 'Your daily essentials live here — Home, Projects, and Work Activities. Less frequent options are neatly tucked inside Team & Reports and Settings.'
        },
        {
            key: 'project-mode',
            title: 'Simple vs Full Project Menu',
            desc: 'In Simple Mode, only 5 essential project tabs are shown (Overview, Tasks, Team, Files, Chat). Open More Tools or switch to Full Mode for Sprints, Milestones, Budget, and more.'
        },
        {
            key: 'view-mode',
            title: 'Simple & Full View Mode',
            desc: 'Stay in Simple Mode for a clean, focused overview, or switch to Full Mode anytime to unlock detailed charts, sprints, tickets, and deadlines.'
        },
        {
            key: 'quick-actions',
            title: 'Quick Actions',
            desc: 'Jump straight into your most common workflows in one click — create a project, open Work Activities, manage team members, or view reports.'
        },
        {
            key: 'kpi-cards',
            title: 'At-a-Glance Summary',
            desc: 'Monitor your active projects, ongoing sprints, task completion rate, and open support tickets without digging through menus.'
        },
        {
            key: 'global-search',
            title: 'Quick Global Search (⌘K)',
            desc: 'Search across projects, tasks, documents, and team members instantly from anywhere in Flovig.'
        },
        {
            key: 'help-button',
            title: 'Help & Guided Tour',
            desc: 'You can replay this guide or switch between Simple and Full Mode anytime from this Help button.'
        }
    ];

    let activeSteps = [];
    let currentIndex = 0;
    let isRunning = false;

    const root       = document.getElementById('fl-tour-root');
    const backdrop   = document.getElementById('fl-tour-backdrop');
    const spotlight  = document.getElementById('fl-tour-spotlight');
    const card       = document.getElementById('fl-tour-card');
    const badgeEl    = document.getElementById('fl-tour-step-badge');
    const titleEl    = document.getElementById('fl-tour-title');
    const descEl     = document.getElementById('fl-tour-desc');
    const progressEl = document.getElementById('fl-tour-progress');
    const prevBtn    = document.getElementById('fl-tour-prev');
    const nextBtn    = document.getElementById('fl-tour-next');
    const skipBtn    = document.getElementById('fl-tour-skip');
    const closeBtn   = document.getElementById('fl-tour-close');

    function isVisible(el) {
        if (!el) return false;
        const style = window.getComputedStyle(el);
        if (style.display === 'none' || style.visibility === 'hidden' || parseFloat(style.opacity) === 0) return false;
        const rect = el.getBoundingClientRect();
        return rect.width > 0 && rect.height > 0;
    }

    function collectSteps() {
        const steps = [];
        for (const def of DEFAULT_STEPS) {
            const candidates = document.querySelectorAll('[data-tour="' + def.key + '"]');
            let target = null;
            for (const c of candidates) {
                if (isVisible(c)) {
                    target = c;
                    break;
                }
            }
            if (target) {
                steps.push({
                    el: target,
                    title: target.getAttribute('data-tour-title') || def.title,
                    desc: target.getAttribute('data-tour-desc') || def.desc
                });
            }
        }
        return steps;
    }

    function positionSpotlightAndCard() {
        if (!isRunning || !activeSteps[currentIndex]) return;
        const step = activeSteps[currentIndex];
        const rect = step.el.getBoundingClientRect();
        const pad = 8;

        const top    = Math.max(4, rect.top - pad);
        const left   = Math.max(4, rect.left - pad);
        const width  = Math.min(window.innerWidth - left - 4, rect.width + pad * 2);
        const height = Math.min(window.innerHeight - top - 4, rect.height + pad * 2);

        spotlight.style.top    = top + 'px';
        spotlight.style.left   = left + 'px';
        spotlight.style.width  = width + 'px';
        spotlight.style.height = height + 'px';

        // Measure card
        const cardW = card.offsetWidth || 340;
        const cardH = card.offsetHeight || 200;
        const gap   = 14;
        const vw    = window.innerWidth;
        const vh    = window.innerHeight;

        let cardTop, cardLeft;

        // Prefer below target; else above; else right; else centered near bottom
        if (top + height + gap + cardH <= vh - 12) {
            cardTop = top + height + gap;
            cardLeft = Math.min(Math.max(12, left), vw - cardW - 12);
        } else if (top - gap - cardH >= 12) {
            cardTop = top - gap - cardH;
            cardLeft = Math.min(Math.max(12, left), vw - cardW - 12);
        } else if (left + width + gap + cardW <= vw - 12) {
            cardTop = Math.min(Math.max(12, top), vh - cardH - 12);
            cardLeft = left + width + gap;
        } else {
            cardTop = Math.max(12, vh - cardH - 20);
            cardLeft = Math.max(12, (vw - cardW) / 2);
        }

        card.style.top  = cardTop + 'px';
        card.style.left = cardLeft + 'px';
    }

    function renderStep() {
        const step = activeSteps[currentIndex];
        if (!step) {
            endTour(true);
            return;
        }

        const total = activeSteps.length;
        badgeEl.textContent = 'Step ' + (currentIndex + 1) + ' of ' + total;
        titleEl.textContent = step.title;
        descEl.textContent  = step.desc;
        progressEl.style.width = Math.round(((currentIndex + 1) / total) * 100) + '%';

        prevBtn.style.display = currentIndex === 0 ? 'none' : '';
        nextBtn.textContent   = currentIndex === total - 1 ? 'Finish' : 'Next';

        const rect = step.el.getBoundingClientRect();
        const inView = rect.top >= 70 && rect.bottom <= window.innerHeight - 70;
        if (!inView) {
            step.el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(positionSpotlightAndCard, 320);
        } else {
            positionSpotlightAndCard();
        }
    }

    function startTour() {
        activeSteps = collectSteps();
        if (activeSteps.length === 0) {
            if (window.showToast) window.showToast('No tour highlights available on this page.', 'warning');
            return;
        }
        currentIndex = 0;
        isRunning = true;
        root.classList.remove('hidden');
        renderStep();
    }

    function endTour(completed) {
        isRunning = false;
        root.classList.add('hidden');
        localStorage.setItem('flovig_tour_done', '1');
        localStorage.setItem('flovig_tour_prompt_dismissed', '1');
        if (completed && window.showToast) {
            window.showToast('Tour completed! You can replay it anytime from Help.', 'success');
        }
    }

    window.startFlovigTour = startTour;

    prevBtn?.addEventListener('click', function () {
        if (currentIndex > 0) {
            currentIndex--;
            renderStep();
        }
    });

    nextBtn?.addEventListener('click', function () {
        if (currentIndex < activeSteps.length - 1) {
            currentIndex++;
            renderStep();
        } else {
            endTour(true);
        }
    });

    skipBtn?.addEventListener('click', function () { endTour(false); });
    closeBtn?.addEventListener('click', function () { endTour(false); });
    backdrop?.addEventListener('click', function () { endTour(false); });

    document.addEventListener('keydown', function (e) {
        if (!isRunning) return;
        if (e.key === 'Escape') {
            endTour(false);
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            nextBtn.click();
        } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            if (currentIndex > 0) prevBtn.click();
        }
    });

    window.addEventListener('resize', positionSpotlightAndCard);
    window.addEventListener('scroll', positionSpotlightAndCard, true);
})();
</script>
