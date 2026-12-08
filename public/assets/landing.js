'use strict';

const stage = document.querySelector('#stage');
const toggle = document.querySelector('#scene-toggle');
const desktop = window.matchMedia('(min-width: 851px) and (prefers-reduced-motion: no-preference)');
let stopScene;
let loading = false;
let preferStatic = false;
try {
    preferStatic = sessionStorage.getItem('orderforge-static-view') === 'yes';
} catch {
    // The choice still works for the current page when storage is restricted.
}

function loadScript(path) {
    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = '/assets/vendor/' + path;
        script.onload = resolve;
        script.onerror = reject;
        document.head.append(script);
    });
}

async function enhance() {
    if (!desktop.matches) {
        stopScene?.();
        stopScene = undefined;
        toggle.hidden = true;
        return;
    }
    if (preferStatic) {
        stopScene?.();
        stopScene = undefined;
        toggle.hidden = false;
        toggle.textContent = 'Enable 3D';
        return;
    }
    if (stopScene || loading) return;
    const probe = document.createElement('canvas').getContext('webgl2', { failIfMajorPerformanceCaveat: true });
    if (!probe) return;
    probe.getExtension('WEBGL_lose_context')?.loseContext();

    loading = true;
    try {
        if (!window.gsap) await loadScript('gsap.min.js');
        await Promise.all([
            window.ScrollTrigger || loadScript('ScrollTrigger.min.js'),
            window.Lenis || loadScript('lenis.min.js'),
        ]);
        const { mount } = await import('./landing-scene.js');
        if (desktop.matches && !preferStatic) {
            stopScene = mount(stage, window.gsap, window.ScrollTrigger, window.Lenis);
            toggle.textContent = 'Use static view';
            toggle.hidden = false;
        }
    } catch {
        stage.classList.remove('has-scene');
    } finally {
        loading = false;
    }
}

desktop.addEventListener('change', enhance);
toggle.addEventListener('click', () => {
    preferStatic = !preferStatic;
    try {
        sessionStorage.setItem('orderforge-static-view', preferStatic ? 'yes' : 'no');
    } catch {
        // The choice still applies to the current page.
    }
    enhance();
});
enhance();
