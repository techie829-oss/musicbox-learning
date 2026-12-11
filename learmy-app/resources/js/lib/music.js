// Shared music helpers: note <-> MIDI <-> frequency conversions.

export const NOTE_NAMES = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
export const WHITE_KEYS = ['C', 'D', 'E', 'F', 'G', 'A', 'B'];

/** Convert a frequency in Hz to the nearest note. Returns null for invalid input. */
export function freqToNote(freq, referenceA4 = 440) {
    if (!freq || freq <= 0 || !Number.isFinite(freq)) return null;

    const exactMidi = 69 + 12 * Math.log2(freq / referenceA4);
    const midi = Math.round(exactMidi);
    const cents = Math.round((exactMidi - midi) * 100);
    const name = NOTE_NAMES[((midi % 12) + 12) % 12];
    const octave = Math.floor(midi / 12) - 1;

    return { name, octave, midi, cents, label: `${name}${octave}`, freq };
}

/** Parse a Tone.js note name like "C#4" / "F#3" to a MIDI number, or null. */
export function noteToMidi(note) {
    if (typeof note !== 'string') return null;
    const match = note.trim().match(/^([A-G])(#|b)?(-?\d)$/);
    if (!match) return null;

    const base = { C: 0, D: 2, E: 4, F: 5, G: 7, A: 9, B: 11 }[match[1]];
    let offset = base;
    if (match[2] === '#') offset += 1;
    if (match[2] === 'b') offset -= 1;

    return offset + (parseInt(match[3], 10) + 1) * 12;
}

export function midiToFreq(midi) {
    return 440 * Math.pow(2, (midi - 69) / 12);
}

/** Build the list of piano keys between two note names (inclusive). */
export function buildKeys(fromNote = 'C4', toNote = 'C6') {
    const from = noteToMidi(fromNote);
    const to = noteToMidi(toNote);
    const keys = [];

    for (let midi = from; midi <= to; midi++) {
        const name = NOTE_NAMES[midi % 12];
        const isBlack = name.includes('#');
        keys.push({
            midi,
            note: `${name}${Math.floor(midi / 12) - 1}`,
            label: name,
            isBlack,
            isWhite: !isBlack,
        });
    }

    return keys;
}
