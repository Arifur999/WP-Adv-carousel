/*!
 * Video Testimonial Carousel v9.0 — Bulletproof infinite loop
 */
(function ($) {
    'use strict';

    $(document).ready(function () {
        $('.avtc-root').each(function () { initCarousel(this); });
    });

    function initCarousel(rootEl) {
        var $root   = $(rootEl);
        var $track  = $root.find('.avtc-track');
        var $all    = $track.find('.avtc-card');
        var $modal  = $root.find('.avtc-modal');
        var $iframe = $root.find('.avtc-iframe');
        var $h5vid  = $root.find('.avtc-html5vid');
        var $ibox   = $root.find('.avtc-iframe-box');
        var $hbox   = $root.find('.avtc-html5-box');
        var $mclose = $root.find('.avtc-mclose');
        var $mbg    = $root.find('.avtc-mbg');

        var total  = $all.length;           // e.g. 27 (9 items × 3)
        var setLen = parseInt($root.data('set'), 10) || total; // e.g. 9
        var cur    = setLen + Math.floor(setLen / 2); // start in middle set
        var timer  = null;
        var lock   = false; // prevent double-firing

        /* ════════════════════════════════
           CLASSES
        ════════════════════════════════ */
        function applyClasses(idx) {
            $all.removeClass('active s1 s2 s3');
            $all.eq(idx).addClass('active');
            if ($all.eq(idx-1).length) $all.eq(idx-1).addClass('s1');
            if ($all.eq(idx+1).length) $all.eq(idx+1).addClass('s1');
            if ($all.eq(idx-2).length) $all.eq(idx-2).addClass('s2');
            if ($all.eq(idx+2).length) $all.eq(idx+2).addClass('s2');
            if ($all.eq(idx-3).length) $all.eq(idx-3).addClass('s3');
            if ($all.eq(idx+3).length) $all.eq(idx+3).addClass('s3');
        }

        /* ════════════════════════════════
           TRANSLATE X CALCULATION
        ════════════════════════════════ */
        function calcTX(idx) {
            applyClasses(idx);
            rootEl.getBoundingClientRect(); // force reflow

            var rootW   = rootEl.offsetWidth;
            var leftSum = 0;

            $all.each(function(i) {
                if (i >= idx) return false;
                var w = this.offsetWidth;
                if (w > 0) {
                    leftSum += w
                        + (parseFloat($(this).css('margin-left'))  || 0)
                        + (parseFloat($(this).css('margin-right')) || 0);
                }
            });

            var $a      = $all.eq(idx);
            var activeW = $a[0].offsetWidth;
            var activeML= parseFloat($a.css('margin-left')) || 0;

            return -(leftSum + activeML) + (rootW / 2) - (activeW / 2);
        }

        /* ════════════════════════════════
           MOVE — instant (no animation)
        ════════════════════════════════ */
        function jumpTo(idx) {
            var tx = calcTX(idx);
            cur = idx;
            $track.css('transition', 'none');
            $track.css('transform', 'translateX(' + tx + 'px)');
            $track[0].getBoundingClientRect(); // flush
        }

        /* ════════════════════════════════
           MOVE — animated slide
        ════════════════════════════════ */
        function slideTo(idx) {
            var tx = calcTX(idx);
            cur = idx;
            $track.css('transition', 'transform 0.68s cubic-bezier(0.77,0,0.175,1)');
            $track.css('transform', 'translateX(' + tx + 'px)');
        }

        /* ════════════════════════════════
           INFINITE LOOP CHECK
           After each slide, if we've drifted
           outside the middle set, silently jump.
        ════════════════════════════════ */
        function loopCheck() {
            // Middle set: indices [setLen .. setLen*2-1]
            if (cur < setLen) {
                jumpTo(cur + setLen);
            } else if (cur >= setLen * 2) {
                jumpTo(cur - setLen);
            }
        }

        /* ════════════════════════════════
           NEXT / PREV
        ════════════════════════════════ */
        function next() {
            if (lock) return;
            lock = true;
            slideTo(cur + 1);
            window.setTimeout(function () {
                loopCheck();   // reposition if needed (instant, no animation)
                lock = false;  // unlock AFTER loop check
            }, 720);           // slightly longer than animation duration
        }

        function prev() {
            if (lock) return;
            lock = true;
            slideTo(cur - 1);
            window.setTimeout(function () {
                loopCheck();
                lock = false;
            }, 720);
        }

        /* ════════════════════════════════
           INIT
        ════════════════════════════════ */
        jumpTo(cur);

        /* ════════════════════════════════
           CLICK SIDE CARDS
        ════════════════════════════════ */
        $all.on('click', function () {
            if (lock) return;
            var idx = $all.index(this);
            if (idx === cur) return;
            idx < cur ? prev() : next();
        });

        /* ════════════════════════════════
           PLAY BUTTON
        ════════════════════════════════ */
        $root.on('click', '.avtc-play', function (e) {
            e.stopPropagation();
            var $card    = $(this).closest('.avtc-card');
            var url      = $card.data('embed');
            var isDirect = ($card.data('direct') === '1' || $card.data('direct') === 1);
            if (!url) return;
            stopAuto();
            if (isDirect) {
                $ibox.hide(); $hbox.show();
                $h5vid.find('source').attr('src', url);
                $h5vid[0].load(); $h5vid[0].play();
            } else {
                $hbox.hide(); $ibox.show();
                $iframe.attr('src', url);
            }
            $modal.addClass('open');
        });

        /* ════════════════════════════════
           MODAL CLOSE
        ════════════════════════════════ */
        function closeModal() {
            $modal.removeClass('open');
            $iframe.attr('src', '');
            try { $h5vid[0].pause(); $h5vid[0].currentTime = 0; } catch (err) {}
            $h5vid.find('source').attr('src', '');
            $ibox.hide(); $hbox.hide();
            startAuto();
        }
        $mclose.on('click', closeModal);
        $mbg.on('click', closeModal);
        $(document).on('keydown.avtc_' + rootEl.id, function (e) {
            if (e.key === 'Escape' || e.keyCode === 27) closeModal();
        });

        /* ════════════════════════════════
           AUTO SLIDE — 3.5s
        ════════════════════════════════ */
        function startAuto() {
            stopAuto();
            timer = window.setInterval(next, 3500);
        }
        function stopAuto() {
            if (timer) { window.clearInterval(timer); timer = null; }
        }
        startAuto();
        $root.on('mouseenter', stopAuto).on('mouseleave', startAuto);

        /* ════════════════════════════════
           TOUCH SWIPE
        ════════════════════════════════ */
        var swipeX = 0;
        rootEl.addEventListener('touchstart', function (e) {
            swipeX = e.touches[0].clientX;
            stopAuto();
        }, { passive: true });
        rootEl.addEventListener('touchend', function (e) {
            var dx = swipeX - e.changedTouches[0].clientX;
            if (Math.abs(dx) > 40) { dx > 0 ? next() : prev(); }
            startAuto();
        }, { passive: true });

        /* ════════════════════════════════
           KEYBOARD
        ════════════════════════════════ */
        $(document).on('keydown.avtcnav_' + rootEl.id, function (e) {
            if (e.key === 'ArrowRight' || e.keyCode === 39) next();
            if (e.key === 'ArrowLeft'  || e.keyCode === 37) prev();
        });

        /* ════════════════════════════════
           RESIZE
        ════════════════════════════════ */
        var resT;
        $(window).on('resize.avtc_' + rootEl.id, function () {
            clearTimeout(resT);
            resT = setTimeout(function () { jumpTo(cur); }, 150);
        });
    }

}(jQuery));
