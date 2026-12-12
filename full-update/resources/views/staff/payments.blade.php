@extends('layouts.app')
@section('title', 'Payments')
@section('content')
<h1>Membership payments</h1>
<div class="card scroll"><h2 style="margin-top:0">To verify</h2>
<p class="mut">Check each reference against the official payment record before approving.</p>
<table><tr><th>Volunteer</th><th>Period</th><th>Amount</th><th>Reference</th><th>Evidence</th><th>Decision</th></tr>
@forelse($pending as $p)<tr><td>{{ $p->membership->user->name }}</td><td>{{ $p->membership->period->name }}</td><td>{{ $p->currency }} {{ number_format($p->amount) }}</td><td>{{ $p->reference }}</td>
  <td>@if($p->evidence_path)<a href="{{ route('staff.payments.evidence', $p) }}">Download</a>@else — @endif</td>
  <td><form method="post" action="{{ route('staff.payments.decide', $p) }}" class="actions">@csrf
    <input name="reason" placeholder="Reason if rejecting" style="min-width:150px">
    <button class="btn sm" name="decision" value="approve">Approve</button><button class="btn bad sm" name="decision" value="reject">Reject</button></form></td></tr>
@empty <tr><td colspan="6" class="mut">Nothing waiting.</td></tr> @endforelse</table></div>
<div class="card scroll"><h2 style="margin-top:0">Recently reviewed</h2>
<table><tr><th>Volunteer</th><th>Reference</th><th>Result</th><th>By</th></tr>
@foreach($recent as $p)<tr><td>{{ $p->membership->user->name }}</td><td>{{ $p->reference }}</td><td><span class="badge {{ $p->status }}">{{ ucfirst($p->status) }}</span> {{ $p->reason }}</td><td>{{ $p->reviewer?->name }}</td></tr>@endforeach</table></div>
@endsection
