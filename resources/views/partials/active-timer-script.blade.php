{{--
    Timer of the spec, section 6.1: time without any interaction for longer than the idle limit does not count.
    Needs an element with id="timer" (the label) and a hidden field with id="time-spent" (the seconds sent with the form).
--}}
<script>
    (() => {
        const idleLimitSeconds = {{ (int) config('review.idle_limit_seconds') }};
        const timeSpentField = document.getElementById('time-spent');
        const timerLabel = document.getElementById('timer');
        let activeSeconds = Number(timeSpentField.value) || 0;
        let lastInteraction = Date.now();

        ['mousemove', 'keydown', 'scroll', 'click'].forEach((eventName) => {
            document.addEventListener(eventName, () => { lastInteraction = Date.now(); }, { passive: true });
        });

        setInterval(() => {
            const idleSeconds = (Date.now() - lastInteraction) / 1000;
            if (document.visibilityState === 'visible' && idleSeconds < idleLimitSeconds) {
                activeSeconds++;
                timeSpentField.value = activeSeconds;
                timerLabel.textContent = `${Math.floor(activeSeconds / 60)}:${String(activeSeconds % 60).padStart(2, '0')}`;
            }
        }, 1000);
    })();
</script>
