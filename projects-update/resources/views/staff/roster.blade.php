<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Attendance list - {{ $a->title }}</title>
<style>
body{font:14px/1.5 system-ui,Arial,sans-serif;margin:24px;color:#111}
h1{font-size:20px;margin:0}p{margin:4px 0 16px;color:#444}
table{width:100%;border-collapse:collapse}th,td{border:1px solid #999;padding:8px;text-align:left}
td.sig{width:30%}button{padding:8px 14px;margin-bottom:16px}
@media print{button{display:none}}
</style></head><body>
<button onclick="window.print()">Print</button>
<h1>{{ $a->title }}</h1>
<p>{{ $a->start_at->format('D j M Y, g:i A') }} | {{ $a->location }} | {{ $roster->count() }} registered</p>
<table><tr><th>#</th><th>Name</th><th>Email</th><th>Signature</th></tr>
@foreach($roster as $i => $r)<tr><td>{{ $i + 1 }}</td><td>{{ $r->user->name }}</td><td>{{ $r->user->email }}</td><td class="sig"></td></tr>@endforeach
</table></body></html>
