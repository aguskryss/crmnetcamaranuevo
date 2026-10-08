<div class="sidebar-online" id="sidebarOnlineUsers">
    <div class="sidebar-online-title">En l&iacute;nea ahora</div>
    @forelse (($onlineUsers ?? collect()) as $onlineUser)
        <div class="sidebar-online-user" title="{{ $onlineUser->email }}">
            <span class="sidebar-online-dot"></span>
            <span>
                <span class="sidebar-online-name">{{ $onlineUser->name }}</span>
                <span class="sidebar-online-meta d-block">
                    {{ $onlineUser->id === auth()->id() ? 'Vos' : 'Activo hace '.$onlineUser->last_seen_at->diffForHumans(null, true) }}
                </span>
            </span>
        </div>
    @empty
        <div class="small text-white-50">Sin actividad reciente.</div>
    @endforelse
</div>
