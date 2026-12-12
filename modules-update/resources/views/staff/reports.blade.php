@extends('layouts.app')
@section('title', 'Reports')
@section('content')
<h1 class="no-print">Reports</h1>
<form method="get" class="card no-print">
  <div class="row">
    <div><label for="type">Report</label><select id="type" name="type">@foreach($types as $k => $l)<option value="{{ $k }}" @selected($type === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label for="project">Project</label><select id="project" name="project"><option value="">All</option>@foreach($projects as $p)<option value="{{ $p->id }}" @selected(($f['project'] ?? '') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
    <div><label for="period">Membership period</label><select id="period" name="period"><option value="">All</option>@foreach($periods as $p)<option value="{{ $p->id }}" @selected(($f['period'] ?? '') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
    <div><label for="from">From</label><input id="from" type="date" name="from" value="{{ $f['from'] ?? '' }}"></div>
    <div><label for="to">To</label><input id="to" type="date" name="to" value="{{ $f['to'] ?? '' }}"></div>
  </div>
  <p class="actions"><button class="btn">Show</button>
    <a class="btn ghost" href="{{ request()->fullUrlWithQuery(['format' => 'csv']) }}">Download CSV</a>
    <button type="button" class="btn ghost" onclick="window.print()">Print / Save as PDF</button></p>
  <p class="mut">Project and dates apply to activity-based reports; period applies to the membership list.</p>
</form>
<div class="card scroll">
  <h2 style="margin-top:0">{{ $types[$type] }} <span class="mut">({{ count($rows) }})</span></h2>
  <table><tr>@foreach($headings as $h)<th>{{ $h }}</th>@endforeach</tr>
  @forelse($rows as $row)<tr>@foreach($row as $c)<td>{{ $c }}</td>@endforeach</tr>
  @empty <tr><td colspan="{{ count($headings) }}" class="mut">Nothing matches these filters.</td></tr> @endforelse</table>
</div>
@endsection
