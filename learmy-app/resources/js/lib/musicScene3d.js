// Three.js music scene: a glowing vinyl disc/orb wrapped in an audio-reactive
// ring of bars, floating 3D notes and dust particles — the pattern used by
// award-winning audio-reactive visualizers (orb + ring bars + parallax).
//
// mountMusicScene(canvas, analyser?) — analyser is an optional Tone.Analyser
// ('fft'). Without one, bars idle-animate with layered sine waves so static
// banners still feel alive.

import * as THREE from 'three';

const GOLD = 0xf5b544;
const VIOLET = 0xa78bfa;
const DEEP = 0x17102a;

function makeNote(material) {
    const group = new THREE.Group();
    const head = new THREE.Mesh(new THREE.SphereGeometry(0.14, 20, 16), material);
    head.scale.set(1.25, 0.85, 0.7);
    head.rotation.z = -0.35;
    const stem = new THREE.Mesh(new THREE.BoxGeometry(0.045, 0.62, 0.045), material);
    stem.position.set(0.16, 0.3, 0);
    const flag = new THREE.Mesh(new THREE.BoxGeometry(0.3, 0.09, 0.04), material);
    flag.position.set(0.3, 0.58, 0);
    flag.rotation.z = -0.25;
    group.add(head, stem, flag);
    return group;
}

export function webglAvailable() {
    try {
        const test = document.createElement('canvas');
        const ctx = test.getContext('webgl2') || test.getContext('webgl');
        if (!ctx) return false;
        ctx.getExtension('WEBGL_lose_context')?.loseContext();
        return true;
    } catch {
        return false;
    }
}

export function mountMusicScene(canvas, analyser = null) {
    if (!webglAvailable()) {
        throw new Error('WebGL unavailable — caller should show the CSS fallback.');
    }
    const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 100);
    camera.position.set(0, 0, 8.2);

    const root = new THREE.Group();
    scene.add(root);

    // Lights: warm key + violet rim + ambient fill.
    scene.add(new THREE.AmbientLight(0xffffff, 0.55));
    const key = new THREE.PointLight(GOLD, 60, 30);
    key.position.set(4, 3, 5);
    scene.add(key);
    const rim = new THREE.PointLight(VIOLET, 40, 30);
    rim.position.set(-5, -2, 3);
    scene.add(rim);

    // Vinyl disc + glowing gold ring (torus) + centre label.
    const disc = new THREE.Mesh(
        new THREE.CircleGeometry(1.5, 64),
        new THREE.MeshStandardMaterial({ color: DEEP, roughness: 0.55, metalness: 0.35 }),
    );
    disc.position.z = -0.04;
    root.add(disc);

    const grooves = new THREE.Mesh(
        new THREE.RingGeometry(0.62, 1.42, 64),
        new THREE.MeshStandardMaterial({ color: 0x241b38, roughness: 0.4, metalness: 0.5 }),
    );
    grooves.position.z = -0.02;
    root.add(grooves);

    const ring = new THREE.Mesh(
        new THREE.TorusGeometry(1.55, 0.07, 18, 120),
        new THREE.MeshStandardMaterial({
            color: GOLD,
            metalness: 0.9,
            roughness: 0.22,
            emissive: 0x8a5a00,
            emissiveIntensity: 0.55,
        }),
    );
    root.add(ring);

    const label = new THREE.Mesh(
        new THREE.CircleGeometry(0.58, 48),
        new THREE.MeshStandardMaterial({
            color: GOLD,
            metalness: 0.65,
            roughness: 0.3,
            emissive: 0x6b4400,
            emissiveIntensity: 0.35,
        }),
    );
    label.position.z = 0.015;
    root.add(label);

    const spindle = new THREE.Mesh(
        new THREE.CircleGeometry(0.09, 24),
        new THREE.MeshStandardMaterial({ color: DEEP, roughness: 0.4 }),
    );
    spindle.position.z = 0.03;
    root.add(spindle);

    // Audio-reactive bars around the disc.
    const BAR_COUNT = 48;
    const barGeo = new THREE.BoxGeometry(0.075, 1, 0.075);
    barGeo.translate(0, 0.5, 0);
    const goldMat = new THREE.MeshStandardMaterial({ color: GOLD, metalness: 0.7, roughness: 0.3, emissive: 0x7a4d00, emissiveIntensity: 0.5 });
    const violetMat = new THREE.MeshStandardMaterial({ color: VIOLET, metalness: 0.7, roughness: 0.3, emissive: 0x3b1d8f, emissiveIntensity: 0.5 });
    const bars = [];
    const barLevels = new Float32Array(BAR_COUNT).fill(0.3);
    for (let i = 0; i < BAR_COUNT; i++) {
        const angle = (i / BAR_COUNT) * Math.PI * 2;
        const bar = new THREE.Mesh(barGeo, i % 3 === 0 ? violetMat : goldMat);
        const radius = 1.95;
        bar.position.set(Math.cos(angle) * radius, Math.sin(angle) * radius, 0);
        bar.rotation.z = angle - Math.PI / 2;
        bar.scale.y = 0.4;
        root.add(bar);
        bars.push(bar);
    }

    // Outer counter-rotating bar ring (violet) for layered depth.
    const OUTER_COUNT = 24;
    const outerGroup = new THREE.Group();
    root.add(outerGroup);
    const outerBars = [];
    const outerLevels = new Float32Array(OUTER_COUNT).fill(0.3);
    for (let i = 0; i < OUTER_COUNT; i++) {
        const angle = (i / OUTER_COUNT) * Math.PI * 2;
        const bar = new THREE.Mesh(barGeo, violetMat);
        const radius = 2.62;
        bar.position.set(Math.cos(angle) * radius, Math.sin(angle) * radius, -0.15);
        bar.rotation.z = angle - Math.PI / 2;
        bar.scale.y = 0.3;
        outerGroup.add(bar);
        outerBars.push(bar);
    }

    // Expanding pulse rings that emanate from the disc.
    const pulseRings = [];
    for (let i = 0; i < 3; i++) {
        const pulse = new THREE.Mesh(
            new THREE.RingGeometry(1.92, 1.97, 96),
            new THREE.MeshBasicMaterial({ color: GOLD, transparent: true, opacity: 0, side: THREE.DoubleSide }),
        );
        pulse.position.z = -0.1;
        root.add(pulse);
        pulseRings.push(pulse);
    }

    // Floating 3D music notes.
    const noteMat = new THREE.MeshStandardMaterial({ color: GOLD, metalness: 0.8, roughness: 0.25, emissive: 0x7a4d00, emissiveIntensity: 0.65 });
    const notes = [];
    for (let i = 0; i < 12; i++) {
        const note = makeNote(i % 4 === 0 ? violetMat : noteMat);
        const angle = (i / 12) * Math.PI * 2 + Math.random() * 0.4;
        const radius = 2.9 + Math.random() * 0.9;
        note.position.set(
            Math.cos(angle) * radius,
            Math.sin(angle) * radius * 0.72,
            (Math.random() - 0.5) * 1.6,
        );
        note.rotation.z = (Math.random() - 0.5) * 0.7;
        note.scale.setScalar(0.8 + Math.random() * 0.5);
        root.add(note);
        notes.push({
            obj: note,
            baseY: note.position.y,
            phase: Math.random() * Math.PI * 2,
            speed: 0.6 + Math.random() * 0.9,
            spin: (Math.random() - 0.5) * 0.6,
        });
    }

    // Dust particles.
    const particleCount = 420;
    const positions = new Float32Array(particleCount * 3);
    for (let i = 0; i < particleCount; i++) {
        const r = 3 + Math.random() * 5;
        const theta = Math.random() * Math.PI * 2;
        const phi = Math.acos(2 * Math.random() - 1);
        positions[i * 3] = r * Math.sin(phi) * Math.cos(theta);
        positions[i * 3 + 1] = r * Math.sin(phi) * Math.sin(theta) * 0.7;
        positions[i * 3 + 2] = r * Math.cos(phi) - 1;
    }
    const particleGeo = new THREE.BufferGeometry();
    particleGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const particles = new THREE.Points(
        particleGeo,
        new THREE.PointsMaterial({ color: 0xd8b4fe, size: 0.045, transparent: true, opacity: 0.75 }),
    );
    scene.add(particles);

    // Pointer parallax.
    let targetX = 0;
    let targetY = 0;
    const onPointerMove = (event) => {
        targetX = (event.clientX / window.innerWidth - 0.5) * 1.4;
        targetY = (event.clientY / window.innerHeight - 0.5) * 0.9;
    };
    window.addEventListener('pointermove', onPointerMove, { passive: true });

    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    let rafId = null;
    let running = true;
    let inView = true;
    const clock = new THREE.Clock();

    function resize() {
        const width = canvas.clientWidth || 300;
        const height = canvas.clientHeight || 300;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
    }
    resize();
    const resizeObserver = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(resize) : null;
    resizeObserver?.observe(canvas);

    function frame() {
        if (!running) return;
        rafId = requestAnimationFrame(frame);
        if (!inView || document.hidden) return;

        const dt = Math.min(clock.getDelta(), 0.05);
        const t = clock.elapsedTime;

        // Bar levels: real analyser (FFT dB values) or layered idle waves.
        let freq = null;
        if (analyser) {
            try {
                freq = analyser.getValue();
            } catch {
                freq = null;
            }
        }
        for (let i = 0; i < BAR_COUNT; i++) {
            let target;
            if (freq && freq.length) {
                const idx = Math.min(freq.length - 1, Math.floor((i / BAR_COUNT) * freq.length));
                const db = freq[idx];
                target = THREE.MathUtils.clamp((db + 72) / 38, 0.04, 1);
            } else {
                target = 0.42 + 0.3 * Math.sin(t * 2.1 + i * 0.65) * Math.cos(t * 1.25 + i * 0.23);
                target = Math.max(0.06, target);
            }
            barLevels[i] += (target - barLevels[i]) * 0.35;
            bars[i].scale.y = 0.22 + barLevels[i] * 1.25;
        }

        // Outer ring mirrors the inner levels, counter-rotating.
        for (let i = 0; i < OUTER_COUNT; i++) {
            let target;
            if (freq && freq.length) {
                const idx = Math.min(freq.length - 1, Math.floor(((i * 2) % BAR_COUNT) / BAR_COUNT * freq.length));
                target = THREE.MathUtils.clamp((freq[idx] + 72) / 38, 0.04, 1);
            } else {
                target = Math.max(0.06, 0.42 + 0.3 * Math.sin(t * 1.7 + i * 0.9) * Math.cos(t * 1.1 + i * 0.4));
            }
            outerLevels[i] += (target - outerLevels[i]) * 0.3;
            outerBars[i].scale.y = 0.18 + outerLevels[i] * 0.85;
        }
        outerGroup.rotation.z -= dt * 0.22;

        // Disc breathes with the average level; slow turntable spin + tilt.
        const avg = barLevels.reduce((a, b) => a + b, 0) / BAR_COUNT;
        const pulse = 1 + avg * 0.05 + Math.sin(t * 1.4) * 0.008;
        ring.scale.setScalar(pulse);
        root.rotation.z += dt * 0.12;
        root.rotation.x = 0.38 + Math.sin(t * 0.25) * 0.08;

        // Pulse rings expand and fade, stronger when the music is louder.
        pulseRings.forEach((pulseRing, i) => {
            const phase = (t * 0.45 + i / pulseRings.length) % 1;
            pulseRing.scale.setScalar(1 + phase * 0.85);
            pulseRing.material.opacity = (1 - phase) * 0.4 * (0.35 + avg);
        });

        for (const note of notes) {
            note.obj.position.y = note.baseY + Math.sin(t * note.speed + note.phase) * 0.16;
            note.obj.rotation.y += dt * note.spin;
        }
        particles.rotation.y += dt * 0.02;

        // Camera parallax (smoothed) + gentle dolly breathing.
        camera.position.x += (targetX - camera.position.x) * 0.04;
        camera.position.y += (-targetY - camera.position.y) * 0.04;
        camera.position.z = 8.2 + Math.sin(t * 0.4) * 0.3;
        camera.lookAt(0, 0, 0);

        renderer.render(scene, camera);
    }

    if (reducedMotion) {
        // Single static frame, no loop.
        camera.lookAt(0, 0, 0);
        renderer.render(scene, camera);
    } else {
        frame();
    }

    const intersectionObserver = typeof IntersectionObserver !== 'undefined'
        ? new IntersectionObserver((entries) => {
            inView = entries[0]?.isIntersecting ?? true;
        })
        : null;
    intersectionObserver?.observe(canvas);

    return {
        dispose() {
            running = false;
            if (rafId) cancelAnimationFrame(rafId);
            window.removeEventListener('pointermove', onPointerMove);
            resizeObserver?.disconnect();
            intersectionObserver?.disconnect();
            scene.traverse((obj) => {
                if (obj.geometry) obj.geometry.dispose();
                const materials = Array.isArray(obj.material) ? obj.material : obj.material ? [obj.material] : [];
                materials.forEach((m) => m.dispose());
            });
            renderer.dispose();
        },
    };
}

/**
 * Wide waveform banner scene: a row of bars like an audio waveform terrain,
 * floating notes above and a soft particle haze. Used as section banners
 * in the Studio and on the homepage.
 */
export function mountWaveScene(canvas, analyser = null) {
    if (!webglAvailable()) {
        throw new Error('WebGL unavailable — caller should show the CSS fallback.');
    }
    const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 100);
    camera.position.set(0, 0.4, 9);
    camera.lookAt(0, 0.2, 0);

    scene.add(new THREE.AmbientLight(0xffffff, 0.6));
    const key = new THREE.PointLight(GOLD, 55, 30);
    key.position.set(3, 4, 5);
    scene.add(key);
    const rim = new THREE.PointLight(VIOLET, 40, 30);
    rim.position.set(-5, 1, 4);
    scene.add(rim);

    const goldMat = new THREE.MeshStandardMaterial({ color: GOLD, metalness: 0.75, roughness: 0.28, emissive: 0x7a4d00, emissiveIntensity: 0.55 });
    const violetMat = new THREE.MeshStandardMaterial({ color: VIOLET, metalness: 0.75, roughness: 0.28, emissive: 0x3b1d8f, emissiveIntensity: 0.55 });

    const BAR_COUNT = 56;
    const barGeo = new THREE.BoxGeometry(0.13, 1, 0.13);
    barGeo.translate(0, 0.5, 0);
    const bars = [];
    const levels = new Float32Array(BAR_COUNT).fill(0.3);
    for (let i = 0; i < BAR_COUNT; i++) {
        const bar = new THREE.Mesh(barGeo, i % 4 === 0 ? violetMat : goldMat);
        bar.position.set(-6.6 + i * 0.24, -1.7, (Math.sin(i * 1.7) > 0.6 ? -0.8 : 0));
        bar.scale.y = 0.5;
        scene.add(bar);
        bars.push(bar);
    }

    // Baseline glow strip under the bars.
    const baseline = new THREE.Mesh(
        new THREE.BoxGeometry(14, 0.05, 0.05),
        new THREE.MeshStandardMaterial({ color: GOLD, emissive: 0xaa7200, emissiveIntensity: 0.8, metalness: 0.6, roughness: 0.3 }),
    );
    baseline.position.y = -1.68;
    scene.add(baseline);

    const notes = [];
    for (let i = 0; i < 10; i++) {
        const note = makeNote(i % 3 === 0 ? violetMat : goldMat);
        note.position.set(-6 + i * 1.3 + Math.random() * 0.5, 0.6 + Math.random() * 1.6, (Math.random() - 0.5) * 1.5);
        note.scale.setScalar(0.7 + Math.random() * 0.5);
        scene.add(note);
        notes.push({ obj: note, baseY: note.position.y, phase: Math.random() * Math.PI * 2, speed: 0.7 + Math.random() * 0.8, spin: (Math.random() - 0.5) * 0.8 });
    }

    const particleCount = 200;
    const positions = new Float32Array(particleCount * 3);
    for (let i = 0; i < particleCount; i++) {
        positions[i * 3] = (Math.random() - 0.5) * 15;
        positions[i * 3 + 1] = (Math.random() - 0.5) * 5;
        positions[i * 3 + 2] = (Math.random() - 0.5) * 4 - 1;
    }
    const particleGeo = new THREE.BufferGeometry();
    particleGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const particles = new THREE.Points(
        particleGeo,
        new THREE.PointsMaterial({ color: 0xf5b544, size: 0.05, transparent: true, opacity: 0.7 }),
    );
    scene.add(particles);

    let targetX = 0;
    const onPointerMove = (event) => {
        targetX = (event.clientX / window.innerWidth - 0.5) * 1.2;
    };
    window.addEventListener('pointermove', onPointerMove, { passive: true });

    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    let rafId = null;
    let running = true;
    let inView = true;
    const clock = new THREE.Clock();

    function resize() {
        const width = canvas.clientWidth || 600;
        const height = canvas.clientHeight || 160;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
    }
    resize();
    const resizeObserver = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(resize) : null;
    resizeObserver?.observe(canvas);

    function frame() {
        if (!running) return;
        rafId = requestAnimationFrame(frame);
        if (!inView || document.hidden) return;

        const dt = Math.min(clock.getDelta(), 0.05);
        const t = clock.elapsedTime;

        let freq = null;
        if (analyser) {
            try {
                freq = analyser.getValue();
            } catch {
                freq = null;
            }
        }
        for (let i = 0; i < BAR_COUNT; i++) {
            let target;
            if (freq && freq.length) {
                const idx = Math.min(freq.length - 1, Math.floor((i / BAR_COUNT) * freq.length));
                target = THREE.MathUtils.clamp((freq[idx] + 72) / 38, 0.04, 1);
            } else {
                const wave =
                    Math.sin(t * 1.8 + i * 0.45) * 0.5 +
                    Math.sin(t * 3.1 - i * 0.22) * 0.3 +
                    Math.sin(t * 0.9 + i * 0.08) * 0.35;
                target = THREE.MathUtils.clamp(0.42 + wave * 0.42, 0.05, 1);
            }
            levels[i] += (target - levels[i]) * 0.32;
            bars[i].scale.y = 0.25 + levels[i] * 2.7;
        }

        for (const note of notes) {
            note.obj.position.y = note.baseY + Math.sin(t * note.speed + note.phase) * 0.18;
            note.obj.rotation.y += dt * note.spin;
        }
        particles.rotation.y += dt * 0.015;

        camera.position.x += (targetX - camera.position.x) * 0.04;
        camera.lookAt(0, 0.2, 0);
        renderer.render(scene, camera);
    }

    if (reducedMotion) {
        renderer.render(scene, camera);
    } else {
        frame();
    }

    const intersectionObserver = typeof IntersectionObserver !== 'undefined'
        ? new IntersectionObserver((entries) => {
            inView = entries[0]?.isIntersecting ?? true;
        })
        : null;
    intersectionObserver?.observe(canvas);

    return {
        dispose() {
            running = false;
            if (rafId) cancelAnimationFrame(rafId);
            window.removeEventListener('pointermove', onPointerMove);
            resizeObserver?.disconnect();
            intersectionObserver?.disconnect();
            scene.traverse((obj) => {
                if (obj.geometry) obj.geometry.dispose();
                const materials = Array.isArray(obj.material) ? obj.material : obj.material ? [obj.material] : [];
                materials.forEach((m) => m.dispose());
            });
            renderer.dispose();
        },
    };
}
