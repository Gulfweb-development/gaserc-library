{{-- Decorative letter sheet (hero art, locked preview). With a letter it shows its public number, date and subject;
     without one it is a blank sheet. Body lines are placeholders. --}}
@props(['letter' => null])
<div class="paper" lang="ar" dir="rtl" aria-hidden="true">
    <div class="pg">
        <div class="lh">
            <img src="{{ asset('images/brand/seal.webp') }}" alt="">
            <div><b>المركز العربي للبحوث التربوية لدول الخليج</b><i>مكتبة المراسلات - دولة الكويت</i></div>
            @if ($letter)
                <div class="rf">الرقم: <bdi dir="ltr">{{ $letter->code }}</bdi><br>التاريخ: {{ $letter->message_date?->locale('ar')->translatedFormat('j F Y') }}</div>
            @endif
        </div>
        @if ($letter)
            <div class="sb"><span>{{ $letter->localized('subject') }}</span></div>
        @else
            <div class="ln" style="width:54%;margin-inline:auto;height:2.2cqw;background:#D9DFE8"></div>
        @endif
        @foreach ([92, 100, 96, 100, 64, 0, 88, 100, 72] as $w)
            <div class="ln" style="width: {{ $w }}%; {{ $w ? '' : 'visibility:hidden' }}"></div>
        @endforeach
        <div class="ft">{{ $letter?->generalCategory?->label }}</div>
    </div>
</div>
