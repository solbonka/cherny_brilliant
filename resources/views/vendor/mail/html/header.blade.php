@props(['url'])
@php
    $logoUrl = rtrim(config('app.url'), '/') . '/app/logo.png';
    $diamondUrl = rtrim(config('app.url'), '/') . '/app/logo_diamond.png';
    $brandName = trim($slot) !== 'Laravel' ? trim($slot) : config('app.name');
@endphp
<tr>
<td class="header" align="center">
<a href="{{ $url }}" style="display: inline-block;">
<table cellpadding="0" cellspacing="0" border="0" role="presentation" align="center">
<tr>
<td align="center" style="background-color: #211d18; border-radius: 10px; padding: 8px 10px;">
<img src="{{ $diamondUrl }}" alt="" width="34" style="display: block; height: 30px; width: auto;">
</td>
</tr>
<tr>
<td align="center" style="padding-top: 12px;">
<img src="{{ $logoUrl }}" alt="{{ $brandName }}" style="display: block; height: 44px; width: auto;">
</td>
</tr>
</table>
</a>
</td>
</tr>
