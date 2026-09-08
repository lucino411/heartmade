/**
 * Single Blog - Social Sharing & Interactive Features
 *
 * @package _wt
 */

document.addEventListener('DOMContentLoaded', function() {
    initShareButtons();
});

function initShareButtons() {
    const shareButtons = document.querySelectorAll('.share-btn');
    if (!shareButtons.length) return;

    const currentUrl = encodeURIComponent(window.location.href);
    const currentTitle = encodeURIComponent(document.title);

    shareButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const platform = this.dataset.platform;

            switch(platform) {
                case 'x':
                    window.open(
                        `https://x.com/intent/tweet?url=${currentUrl}&text=${currentTitle}`,
                        '_blank',
                        'width=550,height=420'
                    );
                    break;
                case 'facebook':
                    window.open(
                        `https://www.facebook.com/sharer/sharer.php?u=${currentUrl}`,
                        '_blank',
                        'width=550,height=420'
                    );
                    break;
                case 'instagram':
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(window.location.href).then(() => {
                            showCopiedFeedback(this, 'instagram');
                            const instaUrl = this.dataset.url || 'https://instagram.com';
                            setTimeout(() => {
                                window.open(instaUrl, '_blank');
                            }, 1500);
                        });
                    } else {
                        window.open(this.dataset.url || 'https://instagram.com', '_blank');
                    }
                    break;
                case 'share':
                    if (navigator.share) {
                        navigator.share({
                            title: document.title,
                            url: window.location.href
                        }).catch(err => console.log('Error sharing:', err));
                    } else {
                        if (navigator.clipboard) {
                            navigator.clipboard.writeText(window.location.href).then(() => {
                                showCopiedFeedback(this, 'share');
                            });
                        }
                    }
                    break;
            }
        });
    });
}

function showCopiedFeedback(btn, type = 'share') {
    const originalHTML = btn.innerHTML;
    const originalClasses = Array.from(btn.classList);
    
    // Set to success state
    btn.innerHTML = '<svg class="text-sm" xmlns="http://www.w3.org/2000/svg" height="1em" viewBox="0 -960 960 960" width="1em"><path fill="currentColor" d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg><span>' + (type === 'instagram' ? 'Enlace copiado' : '') + '</span>';
    btn.className = 'share-btn px-4 py-2 flex items-center justify-center gap-2 rounded-lg bg-green-500 text-white font-bold text-xs uppercase tracking-tighter';

    setTimeout(() => {
        btn.innerHTML = originalHTML;
        btn.className = originalClasses.join(' ');
    }, 2000);
}