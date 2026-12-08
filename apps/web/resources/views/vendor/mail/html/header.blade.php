@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" class="brand" style="display: inline-block;">
<span class="mark"><span class="dot f"></span><span class="dot"></span><br><span class="dot"></span><span class="dot y"></span></span>
<span class="brand-tx">{!! $slot !!}</span>
</a>
</td>
</tr>
