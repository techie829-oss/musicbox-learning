<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import * as Tone from 'tone';
import { mountMusicScene } from '../lib/musicScene3d.js';

const canvasRef = ref(null);
let sceneHandle = null;
let analyser = null;

onMounted(() => {
    if (!canvasRef.value) return;
    try {
        // Bars react to the real Tone output (metronome, instruments, coach).
        analyser = new Tone.Analyser('fft', 64);
        Tone.getDestination().connect(analyser);
    } catch {
        analyser = null;
    }
    try {
        sceneHandle = mountMusicScene(canvasRef.value, analyser);
    } catch {
        // WebGL unavailable — CSS vinyl behind the canvas still shows.
        sceneHandle = null;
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
    <div class="relative h-full w-full">
        <!-- CSS fallback disc: visible when WebGL is unavailable (headless/old devices). -->
        <div class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
            <div class="vinyl-disc flex aspect-square h-[72%] items-center justify-center">
                <div class="flex h-[38%] w-[38%] items-center justify-center rounded-full bg-gradient-to-br from-gold to-amber-600">
                    <div class="h-3 w-3 rounded-full bg-ink ring-2 ring-white/30" />
                </div>
            </div>
        </div>
        <canvas
            ref="canvasRef"
            class="absolute inset-0 h-full w-full"
            aria-hidden="true"
        />
    </div>
</template>
