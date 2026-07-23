@props([
    'route',            // e.g. 'subscriptions.index'
    'formId',           // must match the id on the wrapping <form>
    'dateFrom' => '',   // request('date_from')
    'dateTo'   => '',   // request('date_to')
    'status'   => '',   // request('status') — preserved on clear
    'extra'    => [],   // any additional params to preserve on clear e.g. ['purpose' => 'rental']
])

@php
    $clearParams = array_filter(array_merge(
        $status  ? ['status'  => $status]  : [],
        $extra,
    ));
@endphp

<div x-data="dateRangePicker('{{ $dateFrom }}','{{ $dateTo }}','{{ $formId }}')" style="position:relative;">

    <input type="hidden" name="date_from" :value="fromValue">
    <input type="hidden" name="date_to"   :value="toValue">

    {{-- Trigger --}}
    {{-- SSR trigger: visible before Alpine boots, hidden once Alpine takes over --}}
    <div class="drp-ssr-trigger {{ ($dateFrom || $dateTo) ? 'drp-trigger drp-trigger--active' : 'drp-trigger' }}" aria-hidden="true">
        <svg class="drp-icon" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
            <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
        </svg>
        <span class="drp-range-text" style="{{ ($dateFrom || $dateTo) ? '' : 'color:var(--color-text-muted);' }}">
            @if($dateFrom || $dateTo)
                {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') : '…' }}
                &nbsp;—&nbsp;
                {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('d/m/Y') : '…' }}
            @else
                {{ __('admin.date_from') }} — {{ __('admin.date_to') }}
            @endif
        </span>
        @if(!$dateFrom && !$dateTo)
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color:var(--color-text-muted);">
                <path d="M6 9l6 6 6-6"/>
            </svg>
        @endif
    </div>
    @if($dateFrom || $dateTo)
        <a href="{{ route($route, $clearParams) }}" class="drp-ssr-clear drp-clear" title="{{ __('admin.clear_dates') }}">
            <svg width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path d="M18 6L6 18M6 6l12 12"/>
            </svg>
        </a>
    @endif

    {{-- Alpine trigger: hidden until Alpine boots (x-cloak), then takes over --}}
    <div x-cloak style="display:inline-flex;align-items:center;gap:.375rem;">
        <button type="button" @click="open=!open"
                :class="(fromValue||toValue) ? 'drp-trigger drp-trigger--active' : 'drp-trigger'">
            <svg class="drp-icon" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
            </svg>
            <span class="drp-range-text">
                <span x-show="!fromValue && !toValue" style="color:var(--color-text-muted);">{{ __('admin.date_from') }} — {{ __('admin.date_to') }}</span>
                <span x-show="fromValue || toValue" x-text="(fromValue ? fromLabel : '…') + '  —  ' + (toValue ? toLabel : '…')"></span>
            </span>
            <svg x-show="!fromValue && !toValue" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                 :style="open ? 'transform:rotate(180deg)' : ''" style="transition:transform .2s;color:var(--color-text-muted);">
                <path d="M6 9l6 6 6-6"/>
            </svg>
        </button>

        {{-- Clear — plain link, zero JS --}}
        @if($dateFrom || $dateTo)
            <a href="{{ route($route, $clearParams) }}"
               class="drp-clear" title="{{ __('admin.clear_dates') }}">
                <svg width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </a>
        @endif
    </div>

    {{-- Panel --}}
    <div x-show="open" x-cloak @click.outside="open=false"
         x-transition:enter="drp-enter" x-transition:enter-start="drp-enter-start" x-transition:enter-end="drp-enter-end"
         x-transition:leave="drp-leave" x-transition:leave-start="drp-leave-start" x-transition:leave-end="drp-leave-end"
         class="drp-panel">

        {{-- Summary --}}
        <div class="drp-summary">
            <div class="drp-summary-slot" :class="selecting==='from' ? 'drp-summary-slot--active' : ''">
                <span class="drp-summary-label">{{ __('admin.date_from') }}</span>
                <span class="drp-summary-val" x-text="fromValue ? fromLabel : '—'"></span>
            </div>
            <div class="drp-summary-arrow">→</div>
            <div class="drp-summary-slot" :class="selecting==='to' ? 'drp-summary-slot--active' : ''">
                <span class="drp-summary-label">{{ __('admin.date_to') }}</span>
                <span class="drp-summary-val" x-text="toValue ? toLabel : '—'"></span>
            </div>
        </div>

        {{-- Calendar --}}
        <div class="drp-month">
            <div class="drp-month-nav">
                <button type="button" @click="prevMonth()" class="drp-nav-btn">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg>
                </button>
                <span class="drp-month-title" x-text="MONTHS[month] + ' ' + year"></span>
                <button type="button" @click="nextMonth()" class="drp-nav-btn">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></svg>
                </button>
            </div>
            <div class="drp-weekdays">
                <template x-for="d in DAYS" :key="d"><div x-text="d"></div></template>
            </div>
            <div class="drp-days">
                <template x-for="(cell,i) in cells" :key="'C'+i">
                    <div class="drp-cell" :class="cellWrapClass(cell)">
                        <button x-show="cell.day>0" type="button"
                                @click="selectDay(cell)"
                                @mouseenter="hoverDate=cell.iso"
                                @mouseleave="hoverDate=''"
                                :class="dayBtnClass(cell)"
                                x-text="cell.day||''"></button>
                    </div>
                </template>
            </div>
        </div>

        {{-- Footer --}}
        <div class="drp-footer">
            <span class="drp-hint" x-text="selecting==='to' ? '{{ __('admin.pick_end_date') }}' : '{{ __('admin.pick_start_date') }}'"></span>
            <div class="drp-footer-actions">
                <button type="button" @click="clearDates()" class="drp-btn-ghost">{{ __('admin.clear_dates') }}</button>
                <button type="button" @click="apply()" class="drp-btn-apply"
                        :class="(!fromValue && !toValue) ? 'drp-btn-apply--disabled' : ''">
                    {{ __('admin.filter') }}
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ── Styles (loaded once per page via @once) ── --}}
@once
<style>
/* SSR trigger: visible before Alpine, hidden once Alpine boots */
.drp-ssr-trigger { display: inline-flex; align-items: center; gap: .5rem; cursor: default; }
.drp-ssr-clear   { display: flex; }
/* Once Alpine is active on the page, [x-cloak] elements exist — hide SSR versions */
body.alpine-ready .drp-ssr-trigger,
body.alpine-ready .drp-ssr-clear { display: none !important; }

.drp-trigger {
    display: inline-flex; align-items: center; gap: .5rem;
    padding: 0 .875rem; height: 40px; min-width: 230px;
    border-radius: 10px; border: 1.5px solid var(--color-border);
    background: var(--color-surface); color: var(--color-text);
    font-size: .8125rem; font-weight: 500; font-family: inherit;
    cursor: pointer; white-space: nowrap;
    transition: border-color .15s, background .15s;
}
.drp-trigger:hover         { border-color: #BABABA; background: #FAFAFA; }
.drp-trigger--active       { border-color: var(--color-primary); color: var(--color-primary); }
.drp-trigger--active:hover { background: rgba(231,49,21,.03); }
.drp-icon                  { flex-shrink:0; color: var(--color-text-muted); }
.drp-trigger--active .drp-icon { color: var(--color-primary); }
.drp-range-text            { flex:1; text-align:start; line-height:1; }
.drp-clear {
    display: flex; align-items: center; justify-content: center;
    width: 20px; height: 20px; border-radius: 50%;
    background: #E5E7EB; color: var(--color-text-muted);
    text-decoration: none; flex-shrink: 0;
    transition: background .12s;
}
.drp-clear:hover { background: #D1D5DB; }

.drp-panel {
    position: absolute; inset-inline-start: 0; top: calc(100% + 6px);
    z-index: 1000; width: 300px; max-width: 96vw;
    background: #fff; border: 1px solid #E5E7EB; border-radius: 18px;
    box-shadow: 0 4px 6px rgba(0,0,0,.04), 0 12px 40px rgba(0,0,0,.11);
    overflow: hidden;
}

.drp-summary {
    display: grid; grid-template-columns: 1fr auto 1fr;
    align-items: center; gap: .5rem;
    padding: 1rem 1.25rem; background: #FAFAFA; border-bottom: 1px solid #F0F0F0;
}
.drp-summary-slot {
    display: flex; flex-direction: column; gap: 3px;
    padding: .5rem .75rem; border-radius: 10px;
    border: 1.5px solid #E5E7EB; background: #fff;
    transition: border-color .15s;
}
.drp-summary-slot--active  { border-color: var(--color-primary); background: rgba(231,49,21,.03); }
.drp-summary-label         { font-size: .6rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #9CA3AF; }
.drp-summary-val           { font-size: .9375rem; font-weight: 700; color: #111827; letter-spacing: -.01em; }
.drp-summary-arrow         { color: #D1D5DB; font-size: 1.25rem; line-height: 1; text-align: center; flex-shrink: 0; }

.drp-month { padding: 1.125rem 1.25rem 1.375rem; }
.drp-month-nav { display: flex; align-items: center; justify-content: space-between; margin-bottom: .875rem; }
.drp-month-title { font-size: .9375rem; font-weight: 700; color: #111827; letter-spacing: -.01em; }
.drp-nav-btn {
    width: 30px; height: 30px; border-radius: 8px;
    border: 1px solid #E5E7EB; background: #fff; color: #6B7280;
    cursor: pointer; display: flex; align-items: center; justify-content: center;
    transition: background .1s, border-color .1s, color .1s;
}
.drp-nav-btn:hover { background: #F3F4F6; border-color: #D1D5DB; color: #111827; }

.drp-weekdays { display: grid; grid-template-columns: repeat(7,1fr); margin-bottom: .5rem; }
.drp-weekdays div { text-align: center; font-size: .6875rem; font-weight: 700; color: #9CA3AF; padding: .25rem 0; letter-spacing: .02em; }

.drp-days  { display: grid; grid-template-columns: repeat(7,1fr); }
.drp-cell  { position: relative; display: flex; align-items: center; justify-content: center; height: 36px; }

.drp-cell.is-in-range::before    { content:''; position:absolute; inset:4px 0; background:#FEF2F2; z-index:0; }
.drp-cell.is-range-start::before { content:''; position:absolute; inset:4px 0; background:#FEF2F2; border-radius:0 50% 50% 0; z-index:0; }
.drp-cell.is-range-end::before   { content:''; position:absolute; inset:4px 0; background:#FEF2F2; border-radius:50% 0 0 50%; z-index:0; }

.drp-cell button {
    position: relative; z-index: 1;
    width: 34px; height: 34px; border-radius: 50%; border: none; cursor: pointer;
    font-size: .875rem; font-weight: 500; font-family: inherit;
    color: #374151; background: transparent;
    display: flex; align-items: center; justify-content: center;
    transition: background .1s, color .1s;
}
.drp-cell button:hover            { background: #F3F4F6; }
.drp-cell button.is-today         { color: var(--color-primary); font-weight: 700; }
.drp-cell button.is-today::after  { content:''; position:absolute; bottom:3px; left:50%; transform:translateX(-50%); width:4px; height:4px; border-radius:50%; background:var(--color-primary); }
.drp-cell button.is-in-range-btn  { color: #C0392B; font-weight: 600; }
.drp-cell button.is-endpoint      { background: var(--color-primary); color: #fff; font-weight: 700; }
.drp-cell button.is-endpoint:hover{ background: #C0392B; }

.drp-footer { display:flex; align-items:center; justify-content:space-between; padding:.875rem 1.25rem; border-top:1px solid #F0F0F0; background:#FAFAFA; }
.drp-hint   { font-size:.75rem; color:#9CA3AF; font-weight:500; }
.drp-footer-actions { display:flex; align-items:center; gap:.5rem; }
.drp-btn-ghost {
    font-size:.8125rem; font-weight:600; color:#6B7280;
    background:none; border:none; cursor:pointer; padding:.4rem .75rem;
    border-radius:8px; font-family:inherit; transition:color .12s,background .12s;
}
.drp-btn-ghost:hover { color:#111827; background:#F3F4F6; }
.drp-btn-apply {
    font-size:.8125rem; font-weight:700; color:#fff;
    background:var(--color-primary); border:none; cursor:pointer;
    padding:.45rem 1.25rem; border-radius:9px; font-family:inherit;
    transition:background .12s, opacity .12s;
}
.drp-btn-apply:hover          { background:#C0392B; }
.drp-btn-apply--disabled      { opacity:.35; cursor:not-allowed; pointer-events:none; }

.drp-enter       { transition:opacity .18s ease,transform .18s ease; }
.drp-enter-start { opacity:0; transform:translateY(-8px) scale(.98); }
.drp-enter-end   { opacity:1; transform:translateY(0) scale(1); }
.drp-leave       { transition:opacity .12s ease,transform .12s ease; }
.drp-leave-start { opacity:1; transform:translateY(0) scale(1); }
.drp-leave-end   { opacity:0; transform:translateY(-8px) scale(.98); }
</style>
@endonce

{{-- ── Script (Alpine component — registered once per page via @once) ── --}}
@once
<script>
if (typeof window.dateRangePicker === 'undefined') {
    window.dateRangePicker = function(initFrom, initTo, formId) {
        const MONTHS = ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
        const DAYS   = ['أح','إث','ث','أر','خ','ج','س'];
        const today  = (() => { const d=new Date(); return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`; })();

        function fmt(y,m,d)  { return `${y}-${String(m+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`; }
        function display(s)  { if(!s) return ''; const [y,m,d]=s.split('-'); return `${d}/${m}/${y}`; }
        function parseD(s)   { if(!s) return null; const [y,m,d]=s.split('-').map(Number); return new Date(y,m-1,d); }
        function buildCells(y,m) {
            const first=new Date(y,m,1).getDay(), total=new Date(y,m+1,0).getDate(), cells=[];
            for(let i=0;i<first;i++) cells.push({day:0,iso:''});
            for(let d=1;d<=total;d++) cells.push({day:d,iso:fmt(y,m,d)});
            return cells;
        }

        const now=new Date(), fd=parseD(initFrom), td=parseD(initTo);

        return {
            MONTHS, DAYS,
            open: false,
            fromValue: initFrom||'',
            toValue:   initTo||'',
            hoverDate: '',
            selecting: 'from',
            year:  fd ? fd.getFullYear() : now.getFullYear(),
            month: fd ? fd.getMonth()    : now.getMonth(),

            get cells()     { return buildCells(this.year, this.month); },
            get fromLabel() { return display(this.fromValue); },
            get toLabel()   { return display(this.toValue); },

            selectDay(cell) {
                if (!cell.day) return;
                if (!this.fromValue || this.selecting==='from') {
                    this.fromValue=cell.iso; this.toValue=''; this.selecting='to';
                } else {
                    if (cell.iso < this.fromValue) { this.toValue=this.fromValue; this.fromValue=cell.iso; }
                    else { this.toValue=cell.iso; }
                    this.selecting='from';
                }
            },

            _end() {
                const {fromValue:f,toValue:t,hoverDate:h}=this;
                return (!t&&f&&h>f)?h:t;
            },

            cellWrapClass(cell) {
                if (!cell.day) return '';
                const iso=cell.iso, f=this.fromValue, e=this._end();
                if (!f||!e) return '';
                if (iso===f) return 'is-range-start';
                if (iso===e) return 'is-range-end';
                if (iso>f&&iso<e) return 'is-in-range';
                return '';
            },

            dayBtnClass(cell) {
                if (!cell.day) return '';
                const iso=cell.iso, f=this.fromValue, e=this._end();
                if (iso===f||(iso===e&&iso!==f&&e)) return 'is-endpoint';
                if (f&&e&&iso>f&&iso<e) return 'is-in-range-btn';
                if (iso===today) return 'is-today';
                return '';
            },

            apply() {
                if (!this.fromValue&&!this.toValue) return;
                this.open=false;
                document.getElementById(formId).submit();
            },

            clearDates() {
                this.fromValue=''; this.toValue=''; this.selecting='from'; this.hoverDate='';
            },

            prevMonth() { this.month===0  ?(this.month=11,this.year--):this.month--; },
            nextMonth() { this.month===11 ?(this.month=0, this.year++):this.month++; },
        };
    };
}
</script>
@endonce
