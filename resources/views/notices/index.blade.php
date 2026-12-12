@extends('layouts.app')
@section('title', 'Notices')
@section('content')
<h1>Notices</h1>
<div class="card list">
  @forelse($notices as $n)
    <div class="item" style="display:flex;justify-content:space-between;gap:12px;padding:12px 0;border-bottom:1px solid var(--line)">
      <span>@unless($n->read)<span class="badge pending">New</span> @endunless{{ $n->message }}</span>
      <span class="mut">{{ $n->created_at->diffForHumans() }}</span>
    </div>
  @empty
    <p class="mut">No notices yet.</p>
  @endforelse
  {{ $notices->links() }}
</div>
@endsection
