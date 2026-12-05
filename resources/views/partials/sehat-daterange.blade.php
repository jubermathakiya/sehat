@php
    $fromRaw = $from ?? request('from', '');
    $toRaw = $to ?? request('to', '');
    $fromValue = $fromRaw !== '' && $fromRaw !== null ? sehat_date($fromRaw) : '';
    $toValue = $toRaw !== '' && $toRaw !== null ? sehat_date($toRaw) : '';
    $fromName = $fromName ?? 'from';
    $toName = $toName ?? 'to';
    $placeholder = $placeholder ?? 'Date range';
@endphp
<div class="sehat-daterange">
    <input type="text"
           class="form-control js-daterange"
           placeholder="{{ $placeholder }}"
           autocomplete="off"
           data-date-from="{{ $fromValue }}"
           data-date-to="{{ $toValue }}"
           aria-label="{{ $placeholder }}">
    <input type="hidden" name="{{ $fromName }}" value="{{ $fromValue }}">
    <input type="hidden" name="{{ $toName }}" value="{{ $toValue }}">
</div>
