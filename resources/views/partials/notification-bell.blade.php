@auth
    @php
        $bellUser = auth()->user();
        $recentNotifications = $bellUser->notifications()->latest()->limit(5)->get();
        $unreadCount = $bellUser->unreadNotifications()->count();
    @endphp
    <div class="relative" id="notificationBell">
        <details class="group">
            <summary
                class="list-none cursor-pointer flex items-center gap-1.5 bg-gray-900 border border-gray-700 hover:border-primary/60 text-gray-200 px-3 py-1.5 rounded-lg font-medium [&::-webkit-details-marker]:hidden"
                aria-label="Bildirimler, {{ $unreadCount }} okunmamış"
                aria-haspopup="true"
            >
                <span class="relative" aria-hidden="true">
                    🔔
                    @if($unreadCount > 0)
                        <span
                            data-unread-badge
                            role="status"
                            class="absolute -top-2 -right-2 bg-danger text-white text-[9px] font-bold min-w-[16px] h-4 px-0.5 rounded-full flex items-center justify-center"
                        >{{ $unreadCount }}</span>
                    @endif
                </span>
                <span class="hidden sm:inline">Bildirimler</span>
            </summary>

            <div class="absolute right-0 top-full mt-2 w-80 max-w-[90vw] bg-card border border-gray-700 rounded-xl shadow-2xl z-50 overflow-hidden">
                <div class="flex items-center justify-between px-4 py-2.5 border-b border-gray-800">
                    <span class="text-xs font-bold text-white">Bildirimler</span>
                    @if($unreadCount > 0)
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="text-[11px] text-primary hover:underline">Tümünü okundu işaretle</button>
                        </form>
                    @endif
                </div>

                <div class="max-h-80 overflow-y-auto">
                    @forelse($recentNotifications as $notification)
                        @php
                            $data = $notification->data ?? [];
                            $isApproved = ($data['status'] ?? null) === 'approved';
                        @endphp
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="border-b border-gray-800/70 last:border-0">
                            @csrf
                            <button
                                type="submit"
                                class="w-full text-left px-4 py-3 hover:bg-gray-800/60 transition-colors {{ $notification->read_at ? 'opacity-70' : '' }}"
                            >
                                <span class="flex items-start gap-2">
                                    <span class="mt-1 w-2 h-2 rounded-full shrink-0 {{ $isApproved ? 'bg-success' : 'bg-danger' }}" aria-hidden="true"></span>
                                    <span class="min-w-0">
                                        <span class="block text-xs font-semibold text-white leading-snug">{{ $data['message'] ?? $data['title'] ?? 'Bildirim' }}</span>
                                        @if(!empty($data['note']))
                                            <span class="block text-[11px] text-amber-300 mt-0.5">Not: {{ $data['note'] }}</span>
                                        @endif
                                        <span class="block text-[10px] text-gray-400 mt-0.5">{{ $notification->created_at?->diffForHumans() }}</span>
                                    </span>
                                </span>
                            </button>
                        </form>
                    @empty
                        <p class="px-4 py-6 text-xs text-gray-400 text-center">Henüz bildiriminiz yok.</p>
                    @endforelse
                </div>

                <a href="{{ route('notifications.index') }}" class="block text-center text-xs text-primary hover:bg-gray-800/60 py-2.5 font-medium border-t border-gray-800">
                    Tümünü gör →
                </a>
            </div>
        </details>
    </div>
@endauth
