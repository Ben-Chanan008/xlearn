@props([
    'url',
    'color' => 'primary',
    'align' => 'left',
])
{{-- No align on the table itself: align="left" floats it, and the next paragraph then covers the button --}}
<table class="action" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="{{ $align }}">
<table width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td>
<a href="{{ $url }}" class="button button-{{ $color }}" target="_blank" rel="noopener">{!! $slot !!}</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
