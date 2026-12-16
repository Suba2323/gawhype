(function () {
    'use strict';

    var endpoint = 'track_activity.php';
    var page = window.location.pathname.split('/').pop() || 'index.php';
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function track(type, detail) {
        var payload = {
            type: type,
            page: page,
            detail: detail || ''
        };

        try {
            fetch(endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
                credentials: 'same-origin',
                keepalive: true
            }).catch(function () {});
        } catch (error) {
            // Tracking must never interrupt the visitor's action.
        }
    }

    document.querySelectorAll('[data-track-activity]').forEach(function (element) {
        element.addEventListener('click', function () {
            var detail = element.getAttribute('data-activity-detail')
                || (element.textContent || '').trim().slice(0, 120);
            track(element.getAttribute('data-track-activity'), detail);
        });
    });

    document.querySelectorAll('[data-video-target]').forEach(function (button) {
        button.addEventListener('click', function () {
            var video = document.getElementById(button.getAttribute('data-video-target'));
            var detail = button.getAttribute('data-activity-detail') || 'video';

            track('video_click', detail);

            if (!video) {
                return;
            }

            video.scrollIntoView({ behavior: reducedMotion.matches ? 'instant' : 'smooth', block: 'center' });
            video.focus({ preventScroll: true });

            var playPromise = video.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(function () {});
            }
        });
    });

    document.querySelectorAll('video[data-video-id]').forEach(function (video) {
        var viewed = false;

        video.addEventListener('play', function () {
            if (viewed) {
                return;
            }
            viewed = true;
            track('video_view', video.getAttribute('data-activity-detail') || video.getAttribute('data-video-id') || 'video');
        });
    });
})();
