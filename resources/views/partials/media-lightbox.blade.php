<!-- Global media lightboxes: video (fragman/röportaj) + stills galerisi -->
<div
    id="videoLightboxModal"
    class="fixed inset-0 bg-black/90 backdrop-blur-md z-[60] hidden items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-label="Video oynatıcı"
    onclick="closeVideoLightbox()"
>
    <div class="relative w-full max-w-4xl bg-gray-950 border border-gray-800 rounded-2xl overflow-hidden shadow-2xl" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-800 gap-3">
            <span id="videoLightboxTitle" class="text-xs font-bold uppercase tracking-wider text-primary truncate">🎬 Video</span>
            <button type="button" onclick="closeVideoLightbox()" aria-label="Videoyu kapat" class="text-gray-400 hover:text-white text-xl leading-none cursor-pointer shrink-0">&times;</button>
        </div>
        <div class="aspect-video w-full bg-black">
            <iframe
                id="videoLightboxIframe"
                src=""
                title="Video"
                class="w-full h-full"
                allow="autoplay; fullscreen; picture-in-picture; accelerometer; clipboard-write; encrypted-media; gyroscope"
                allowfullscreen
                referrerpolicy="strict-origin-when-cross-origin"
            ></iframe>
        </div>
    </div>
</div>

<div
    id="imageLightboxModal"
    class="fixed inset-0 bg-black/95 backdrop-blur-md z-[60] hidden items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-label="Film karesi görüntüleyici"
    onclick="closeImageLightbox()"
>
    <div class="relative w-full max-w-5xl" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between px-1 pb-3 gap-3">
            <span id="imageLightboxCaption" class="text-sm text-gray-200 truncate"></span>
            <span class="flex items-center gap-2 shrink-0">
                <span id="imageLightboxCounter" class="text-xs text-gray-400"></span>
                <button type="button" onclick="closeImageLightbox()" aria-label="Görüntüyü kapat" class="text-gray-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
            </span>
        </div>
        <img id="imageLightboxImg" src="" alt="" class="w-full max-h-[75vh] object-contain rounded-xl bg-gray-900">
        <button
            type="button"
            onclick="stepImageLightbox(-1)"
            aria-label="Önceki kare"
            class="absolute left-2 top-1/2 -translate-y-1/2 bg-black/70 hover:bg-black text-white w-10 h-10 rounded-full text-lg cursor-pointer"
        >←</button>
        <button
            type="button"
            onclick="stepImageLightbox(1)"
            aria-label="Sonraki kare"
            class="absolute right-2 top-1/2 -translate-y-1/2 bg-black/70 hover:bg-black text-white w-10 h-10 rounded-full text-lg cursor-pointer"
        >→</button>
    </div>
</div>
