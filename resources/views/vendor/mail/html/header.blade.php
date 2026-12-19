@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('flovig_logo.png') }}" class="logo" alt="{{ trim(strip_tags($slot)) ?: 'Flovig' }}" style="height: 40px; width: auto; max-height: 40px;">
</a>
</td>
</tr>
