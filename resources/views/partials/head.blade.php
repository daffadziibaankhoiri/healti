<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>{{ $title }} | {{ config('app.name') }}</title>
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
{{-- Tema diterapkan sebelum first paint supaya tidak berkedip. --}}
<script>(function(){try{var s=localStorage.getItem('healti-theme');var d=s?s==='dark':matchMedia('(prefers-color-scheme: dark)').matches;document.documentElement.classList.toggle('dark',d);}catch(e){}})();</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
