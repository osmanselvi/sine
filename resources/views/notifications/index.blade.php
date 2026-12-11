@extends('layouts.app')

@section('title', 'Bildirimlerim | Cinema Culture')

@section('content')
<div class="min-h-screen bg-background text-text">
    <main class="py-8 max-w-3xl mx-auto px-4 space-y-6">
        @if(session('status'))
            <div class="bg-success/15 border border-success/40 text-success px-4 py-3 rounded-xl text-sm font-medium">
                ✓ {{ session('status') }}
            </div>
        @endif

        <section class="bg-card border border-gray-800 rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <div>
                    <h1 class="text-2xl font-bold text-white">🔔 Bildirimlerim</h1>
                    <p class="text-sm text-gray-400 mt-1" role="status">
                        {{ $unreadCount }} okunmamış bildiriminiz var.
                    </p>
                </div>
                @if($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-primary">Tümünü okundu işaretle</button>
                    </form>
                @endif
            </div>

            <nav class="flex items-center gap-2 text-xs" aria-label="Bildirim filtresi">
                @foreach(['all' => 'Tümü', 'unread' => 'Okunmamış', 'read' => 'Okunmuş'] as $value => $label)
                    <a
                        href="{{ route('notifications.index', ['filter' => $value]) }}"
                        aria-current="{{ $filter === $value ? 'page' : 'false' }}"
                        class="px-3 py-1.5 rounded-lg font-medium transition-colors {{ $filter === $value ? 'bg-primary text-white' : 'bg-gray-900 text-gray-300 border border-gray-700 hover:border-primary/50' }}"
                    >{{ $label }}</a>
                @endforeach
            </nav>
        </section>

        <section class="bg-card border border-gray-800 rounded-2xl overflow-hidden">
            @forelse($notifications as $notification)
                @php
                    $data = $notification->data ?? [];
                    $isApproved = ($data['status'] ?? null) === 'approved';
                @endphp
                <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="border-b border-gray-800/70 last:border-0">
                    @csrf
                    <button type="submit" class="w-full text-left px-5 py-4 hover:bg-gray-800/50 transition-colors {{ $notification->read_at ? 'opacity-70' : '' }}">
                        <span class="flex items-start gap-3">
                            <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0 {{ $isApproved ? 'bg-success' : 'bg-danger' }}" aria-hidden="true"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-white">{{ $data['message'] ?? $data['title'] ?? 'Bildirim' }}</span>
                                @if(!empty($data['note']))
                                    <span class="block text-xs text-amber-300 mt-1">Editör notu: {{ $data['note'] }}</span>
                                @endif
                                <span class="block text-[11px] text-gray-400 mt-1">
                                    {{ $notification->created_at?->format('d.m.Y H:i') }} • {{ $notification->created_at?->diffForHumans() }}
                                    @unless($notification->read_at)
                                        • <span class="text-primary font-semibold">Yeni</span>
                                    @endunless
                                </span>
                            </span>
                            <span class="text-primary text-sm shrink-0" aria-hidden="true">→</span>
                        </span>
                    </button>
                </form>
            @empty
                <div class="px-5 py-16 text-center space-y-2">
                    <p class="text-3xl" aria-hidden="true">🔔</p>
                    <p class="text-sm text-gray-300 font-medium">Bildiriminiz bulunmuyor.</p>
                    <p class="text-xs text-gray-400">İçerikleriniz onaylandığında veya reddedildiğinde burada göreceksiniz.</p>
                </div>
            @endforelse
        </section>

        @if($notifications->hasPages())
            <div>
                {{ $notifications->links() }}
            </div>
        @endif
    </main>
</div>
@endsection
