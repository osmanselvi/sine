@php
    $submitFunction = 'submit'.ucfirst($targetType).'Comment';
@endphp

<div class="bg-gray-900/60 border border-gray-800 rounded-xl p-4 space-y-2">
    <div class="flex items-center justify-between gap-2">
        <div class="text-sm font-semibold text-primary">{{ $comment->user?->name ?? 'Kullanıcı' }}</div>
        <div class="text-[11px] text-gray-400">{{ $comment->created_at?->diffForHumans() }}</div>
    </div>
    <p class="text-sm text-gray-200 leading-relaxed">{{ $comment->content }}</p>

    @if($comment->replies->isNotEmpty())
        <div class="ml-4 pl-4 border-l-2 border-gray-700 space-y-3 pt-2">
            @foreach($comment->replies as $reply)
                <div class="bg-gray-950/60 rounded-lg p-3 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-secondary">{{ $reply->user?->name ?? 'Kullanıcı' }}</span>
                        <span class="text-[10px] text-gray-500">{{ $reply->created_at?->diffForHumans() }}</span>
                    </div>
                    <p class="text-xs text-gray-200 leading-relaxed">{{ $reply->content }}</p>
                </div>
            @endforeach
        </div>
    @endif

    @auth
        <details class="pt-1">
            <summary class="text-xs text-gray-400 hover:text-primary cursor-pointer">↩ Yanıtla</summary>
            <form onsubmit="{{ $submitFunction }}(event, {{ $targetId }}, {{ $comment->id }})" class="flex flex-col sm:flex-row gap-2 pt-2">
                <textarea rows="2" required maxlength="2000" class="flex-1 bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-white text-xs" placeholder="Yanıtınız..."></textarea>
                <button type="submit" class="btn btn-sm btn-primary text-xs shrink-0">Yanıtla</button>
            </form>
        </details>
    @endauth
</div>
