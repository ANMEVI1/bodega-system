/**
 * Downsample Float32 microphone samples to 16kHz mono 16-bit PCM RIFF WAV.
 * Accepted directly by Windows SAPI & Whisper without needing FFmpeg on the host.
 */
export function encodePcmWav(chunks: Float32Array[], sourceSampleRate: number, targetSampleRate = 16000): Blob {
  let totalLen = 0;
  for (const chunk of chunks) {
    totalLen += chunk.length;
  }

  const merged = new Float32Array(totalLen);
  let offset = 0;
  for (const chunk of chunks) {
    merged.set(chunk, offset);
    offset += chunk.length;
  }

  let resampled: Float32Array;
  if (sourceSampleRate === targetSampleRate || merged.length === 0) {
    resampled = merged;
  } else {
    const ratio = sourceSampleRate / targetSampleRate;
    const outLen = Math.max(1, Math.round(merged.length / ratio));
    resampled = new Float32Array(outLen);
    for (let i = 0; i < outLen; i++) {
      const start = Math.floor(i * ratio);
      const end = Math.min(merged.length, Math.floor((i + 1) * ratio));
      if (end <= start) {
        resampled[i] = merged[Math.min(start, merged.length - 1)] ?? 0;
      } else {
        let sum = 0;
        for (let j = start; j < end; j++) {
          sum += merged[j];
        }
        resampled[i] = sum / (end - start);
      }
    }
  }

  const buffer = new ArrayBuffer(44 + resampled.length * 2);
  const view = new DataView(buffer);

  const writeStr = (pos: number, str: string) => {
    for (let i = 0; i < str.length; i++) {
      view.setUint8(pos + i, str.charCodeAt(i));
    }
  };

  writeStr(0, "RIFF");
  view.setUint32(4, 36 + resampled.length * 2, true);
  writeStr(8, "WAVE");
  writeStr(12, "fmt ");
  view.setUint32(16, 16, true); // PCM chunk size
  view.setUint16(20, 1, true); // Linear PCM
  view.setUint16(22, 1, true); // Mono
  view.setUint32(24, targetSampleRate, true);
  view.setUint32(28, targetSampleRate * 2, true); // byte rate
  view.setUint16(32, 2, true); // block align
  view.setUint16(34, 16, true); // bits per sample
  writeStr(36, "data");
  view.setUint32(40, resampled.length * 2, true);

  let samplePos = 44;
  for (let i = 0; i < resampled.length; i++) {
    const s = Math.max(-1, Math.min(1, resampled[i]));
    view.setInt16(samplePos, s < 0 ? s * 0x8000 : s * 0x7fff, true);
    samplePos += 2;
  }

  return new Blob([view], { type: "audio/wav" });
}
