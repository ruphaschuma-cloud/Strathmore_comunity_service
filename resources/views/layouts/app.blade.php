<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Community Service') · Strathmore Community Service</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<script>(function(){var t=null;try{t=localStorage.getItem('theme')}catch(e){}if(!t){t=window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t)})();</script>
</head>
<body>
<header class="top"><div class="wrap">
  <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.png') }}" alt="Strathmore University - Community Service Department" height="46"></a>
  <button type="button" class="menu" id="menu" aria-label="Open menu" aria-expanded="false" aria-controls="nav">&#9776;</button>
  <nav class="links" id="nav" aria-label="Main">
    <a href="{{ route('activities.index') }}">Activities</a>
    @auth
      <a href="{{ route('dashboard') }}">My dashboard</a>
      <a href="{{ route('membership') }}">Membership</a>
      <a href="{{ route('profile') }}">Profile</a>
      <a class="bell" href="{{ route('notices') }}" aria-label="Notices">&#128276;<span class="bt"> Notices</span>@if($unread = auth()->user()->notices()->where('read', false)->count())<span class="count">{{ $unread > 9 ? '9+' : $unread }}</span>@endif</a>
      @if(auth()->user()->isLeader())<a href="{{ route('leader.index') }}">Leading</a>@endif
      @if(auth()->user()->isStaff())<a href="{{ route('staff.dashboard') }}">Staff</a>@endif
      <form class="inline" method="post" action="{{ route('logout') }}">@csrf<button class="btn ghost sm">Sign out</button></form>
    @else
      <a href="{{ route('login') }}">Sign in</a>
    @endauth
    <button type="button" id="theme" class="theme" aria-label="Switch to dark mode">&#9790;</button>
  </nav>
</div></header>
<main><div class="wrap">
  @if(session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
  @if(session('error'))<div class="flash err">{{ session('error') }}</div>@endif
  @if(session('errors_list'))<div class="flash err"><ul>@foreach(session('errors_list') as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @if($errors->any())<div class="flash err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @yield('content')
</div></main>
<footer>Strathmore University · Community Service Department</footer>
<script>
(function(){
var m=document.getElementById('menu'),n=document.getElementById('nav');
m.addEventListener('click',function(){var o=n.classList.toggle('open');m.setAttribute('aria-expanded',o);m.innerHTML=o?'&#10005;':'&#9776;'});
// phones: label every table cell with its column heading so rows can stack as cards
document.querySelectorAll('table').forEach(function(t){
  var h=[].map.call(t.querySelectorAll('tr:first-child th'),function(x){return x.textContent.trim()});
  [].forEach.call(t.querySelectorAll('tr'),function(r){
    if(r.querySelector('th'))r.classList.add('hdr');
    [].forEach.call(r.children,function(c,i){if(c.tagName==='TD'&&h[i])c.setAttribute('data-label',h[i])});
  });
});
})();
(function(){var b=document.getElementById('theme');
function set(t){document.documentElement.setAttribute('data-theme',t);
b.textContent=t==='dark'?'☀':'☾';
b.setAttribute('aria-label',t==='dark'?'Switch to light mode':'Switch to dark mode');
try{localStorage.setItem('theme',t)}catch(e){}}
set(document.documentElement.getAttribute('data-theme')||'light');
b.addEventListener('click',function(){set(document.documentElement.getAttribute('data-theme')==='dark'?'light':'dark')});})();
</script>
</body></html>
