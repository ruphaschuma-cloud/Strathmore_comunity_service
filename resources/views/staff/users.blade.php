@extends('layouts.app')
@section('title', 'Users')
@section('content')
<h1>Users and roles</h1>
<div class="card actions">
  <form method="get" class="actions" style="flex:1"><input name="q" value="{{ $q }}" placeholder="Search name or email" style="max-width:320px"><button class="btn ghost">Search</button></form>
  <a class="btn" href="{{ route('staff.users.create') }}">Add user</a>
</div>
<div class="card scroll"><table>
  <tr><th>Name</th><th>Email</th><th>Roles</th><th>Status</th><th></th></tr>
  @forelse($users as $u)
  <tr>
    <td>{{ $u->name }}</td><td>{{ $u->email }}</td>
    <td>{{ $u->roles->pluck('role')->map(fn ($r) => str_replace('_', ' ', $r))->implode(', ') }}</td>
    <td>@if($u->suspended)<span class="badge suspended">Suspended</span>@else<span class="badge active">Active</span>@endif</td>
    <td class="actions">
      <a class="btn ghost sm" href="{{ route('staff.users.edit', $u) }}">Edit</a>
      @if($u->suspended)
        <form class="inline" method="post" action="{{ route('staff.users.restore', $u) }}">@csrf<button class="btn ghost sm">Restore</button></form>
      @elseif($u->id !== auth()->id())
        <form class="inline actions" method="post" action="{{ route('staff.users.suspend', $u) }}">@csrf
          <input name="reason" placeholder="Reason" required style="width:140px"><button class="btn bad sm">Suspend</button></form>
      @endif
    </td>
  </tr>
  @empty <tr><td colspan="5" class="mut">No users found.</td></tr> @endforelse
</table>{{ $users->links() }}</div>
@endsection
