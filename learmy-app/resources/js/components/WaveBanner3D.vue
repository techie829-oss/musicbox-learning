<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import * as Tone from 'tone';
import { mountWaveScene } from '../lib/musicScene3d.js';

const canvasRef = ref(null);
let sceneHandle = null;
let analyser = null;

onMounted(() => {
    if (!canvasRef.value) return;
    try {
        analyser = new Tone.Analyser('fft', 64);
        Tone.getDestination().connect(analyser);
    } catch {
        analyser = null;
    }
    try {
        sceneHandle = mountWaveScene(canvasRef.value, analyser);
    } catch {
        sceneHandle = null; // CSS fallback behind the canvas still animates
    }
});

onUnmounted(() => {
    sceneHandle?.dispose();
    try {
        analyser?.dispose();
    } catch {
        // already disconnected by Tone teardown
    }
});
</script>

<template>
    <div class="relative h-44 overflow-hidden rounded-3xl border border-amber-400/20 bg-gradient-to-b from-plum via-ink to-black shadow-xl sm:h-52" role="img" aria-label="Animated audio waveform banner — bars react to the music you play">
        <div class="music-lines absolute inset-0 opacity-70" aria-hidden="true" />
        <!-- CSS fallback equalizer (visible when WebGL is unavailable) -->
        <div class="eq absolute inset-x-0 bottom-10 justify-center" style="height: 110px" aria-hidden="true">
            <span /><span /><span /><span /><span /><span /><span /><span /><span /><span /><span /><span />
        </div>
        <canvas ref="canvasRef" class="absolute inset-0 h-full w-full" aria-hidden="true" />
        <p class="pointer-events-none absolute bottom-3 left-4 text-[11px] font-bold tracking-[0.25em] text-amber-300/90 uppercase">
            Live waveform · reacts to your playing
        </p>
    </div>
</template>
