<!-- Include Preloader -->
<div id="preloader" aria-hidden="true">
    <div class="preloader-inner">
        <!-- Loading video animation -->
        <video id="loadingVideo" autoplay muted playsinline>
            <source src="img/balaji/loading.webm" type="video/webm">
            <!-- Fallback spinner if video fails -->
            <!--<div class="spinner"></div>-->
        </video>
    </div>
</div>

<style>
    #preloader {
        position: fixed;
        inset: 0;
        background: #fff;
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 9999;
        overflow: hidden;
    }

    .preloader-inner {
        position: relative;
        display: flex;
        justify-content: center;
        align-items: center;
        width: 400px;
        height: 400px;
    }

    #loadingVideo {
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: transparent;
    }

    .spinner {
        width: 60px;
        height: 60px;
        border: 4px solid #f3f3f3;
        border-top: 4px solid #845848;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    /* Prevent scrolling while preloader is visible */
    html.preloading, 
    body.preloading {
        height: 100%;
        overflow: hidden;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>
<script>
    document.body.classList.add('preloading');
    document.documentElement.classList.add('preloading');

    // Force remove preloader after maximum 4 seconds
    setTimeout(() => {
        const overlay = document.getElementById("preloader");
        const body = document.body;
        const html = document.documentElement;
        
        if (overlay) {
            overlay.remove();
            body.classList.remove('preloading');
            html.classList.remove('preloading');
        }
    }, 4000);

    // Video plays for 2 seconds then animates to logo
    setTimeout(() => {
        const inner = document.querySelector("#preloader .preloader-inner");
        const overlay = document.getElementById("preloader");
        const video = document.getElementById("loadingVideo");
        const body = document.body;
        const html = document.documentElement;

        if (!overlay) return; // Already removed

        // Stop the video
        if (video) {
            video.pause();
            video.currentTime = 0;
        }

        // Look for the site logo and animate to it
        const target = document.getElementById('siteLogo');
        
        if (!target) {
            // No target found - just fade out
            overlay.style.transition = "opacity 0.6s ease";
            overlay.style.opacity = 0;
            setTimeout(() => {
                if (overlay && overlay.parentNode) {
                    overlay.remove();
                }
                body.classList.remove('preloading');
                html.classList.remove('preloading');
            }, 600);
            return;
        }

        const targetRect = target.getBoundingClientRect();
        const innerRect = inner.getBoundingClientRect();

        // Calculate movement to logo position
        const translateX = (targetRect.left + targetRect.width / 2) - (innerRect.left + innerRect.width / 2);
        const translateY = (targetRect.top + targetRect.height / 2) - (innerRect.top + innerRect.height / 2);
        const scale = Math.min(targetRect.width / innerRect.width, targetRect.height / innerRect.height) * 0.6;

        // Animate to header logo
        anime({
            targets: inner,
            translateX: translateX,
            translateY: translateY,
            scale: scale,
            duration: 1000,
            easing: "easeInOutCubic",
            complete: () => {
                overlay.style.transition = "opacity 0.4s ease";
                overlay.style.opacity = 0;
                setTimeout(() => {
                    if (overlay && overlay.parentNode) {
                        overlay.remove();
                    }
                    body.classList.remove('preloading');
                    html.classList.remove('preloading');
                }, 400);
            }
        });
    }, 2000);
</script>