@extends('layouts.app')
@section('title', $activity->title)
@section('content')
<h1>{{ $activity->title }}</h1>
<p class="mut">{{ $activity->start_at->format('D j M Y, g:i A') }} – {{ $activity->end_at->format('g:i A') }} · {{ $activity->location }}</p>
<div class="card">
  <h2 style="margin-top:0">Post an update to volunteers</h2>
  <p class="mut">Share important information (meeting point, what to bring, a change). Everyone registered gets a notice and sees it on the activity page.</p>
  <form method="post" action="{{ route('leader.announce', $activity) }}">@csrf
    <textarea name="message" maxlength="500" required placeholder="e.g. Meet at the main gate at 7:45 AM. Bring gloves and water."></textarea>
    <p><button class="btn">Post update</button></p>
  </form>
  @foreach($announcements as $n)
    <div style="border-top:1px solid var(--line);padding:10px 0;display:flex;justify-content:space-between;gap:12px">
      <div>{{ $n->message }}<div class="mut">{{ $n->author->name }} · {{ $n->created_at->diffForHumans() }}</div></div>
      <form method="post" action="{{ route('leader.announce.remove', [$activity, $n]) }}">@csrf @method('DELETE')<button class="btn ghost sm">Remove</button></form>
    </div>
  @endforeach
</div>
<form method="post" action="{{ route('leader.save', $activity) }}" class="card scroll">@csrf
  <h2 style="margin-top:0">Attendance and service time</h2>
  <p class="mut">Mark each volunteer, then submit. Hours are calculated from the actual times minus breaks. Staff verify before they count. Changing an approved record needs a reason.</p>
  <table>
    <tr><th>Volunteer</th><th>Attendance</th><th>Start</th><th>End</th><th>Break (min)</th><th>Tasks</th><th>Effort</th><th>Status / reason</th></tr>
    @forelse($regs as $r)
      @php $p = $r->participation; $id = $r->id; $fmt = 'Y-m-d\TH:i'; @endphp
      <tr>
        <td>{{ $r->user->name }}</td>
        <td><select name="rows[{{ $id }}][attendance]" aria-label="Attendance for {{ $r->user->name }}"><option value="">—</option>
          @foreach(['attended','absent','excused'] as $o)<option value="{{ $o }}" @selected($p?->attendance === $o)>{{ ucfirst($o) }}</option>@endforeach</select></td>
        <td><input type="datetime-local" name="rows[{{ $id }}][start]" value="{{ ($p?->actual_start ?? $activity->start_at)->format($fmt) }}"></td>
        <td><input type="datetime-local" name="rows[{{ $id }}][end]" value="{{ ($p?->actual_end ?? $activity->end_at)->format($fmt) }}"></td>
        <td><input type="number" min="0" name="rows[{{ $id }}][break]" value="{{ $p?->break_minutes ?? 0 }}" style="width:80px"></td>
        <td><input name="rows[{{ $id }}][tasks]" value="{{ $p?->tasks }}"></td>
        <td><select name="rows[{{ $id }}][effort]">@foreach(['light','moderate','high'] as $o)<option value="{{ $o }}" @selected(($p?->effort_level ?? $activity->effort_level) === $o)>{{ ucfirst($o) }}</option>@endforeach</select></td>
        <td>@if($p)<span class="badge {{ $p->review_state }}">{{ $p->review_state === 'submitted' ? 'Pending' : ucfirst($p->review_state) }}</span> {{ $p->hours }} h
            @if($p->review_state === 'rejected')<div class="mut">{{ $p->review_note }}</div>@endif @endif
            <input name="rows[{{ $id }}][reason]" placeholder="Reason (if changing approved)"></td>
      </tr>
    @empty <tr><td colspan="8" class="mut">No registered volunteers yet.</td></tr> @endforelse
  </table>
  @if($regs->count())<p><button class="btn">Submit to staff</button></p>@endif
</form>
@endsection
