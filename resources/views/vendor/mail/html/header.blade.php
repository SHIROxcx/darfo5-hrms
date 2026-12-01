@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
{{-- The logo travels inside the email (App\Listeners\EmbedEmailLogo): an inbox cannot load a picture from the office server. --}}
<img src="cid:hris-logo.png" class="logo" width="72" height="72" alt="Department of Agriculture, Regional Field Office 5">
<span class="brand">DA RFO 5 &mdash; HRIS</span>
</a>
</td>
</tr>
