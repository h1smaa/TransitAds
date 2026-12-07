@props(['name'])
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
@case('dashboard')<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>@break
@case('vehicles')<path d="m4 11 2-6h12l2 6M3 17v3m18-3v3M3 11h18v6H3zM6 14h2m8 0h2"/>@break
@case('screens')<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/>@break
@case('campaigns')<path d="M3 9h6l10-5v16l-10-5H3zM7 15l2 6h3l-2-6m12-5v4"/>@break
@case('analytics')<path d="M4 4v16h16M8 16v-3m5 3V8m5 8v-6"/>@break
@case('monitoring')<path d="M3 12h4l3-7 4 14 3-7h4"/>@break
@default<circle cx="12" cy="8" r="3"/><path d="M4 20c0-7 16-7 16 0"/>
@endswitch
</svg>