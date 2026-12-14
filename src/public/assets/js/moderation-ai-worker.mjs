import * as ort from '../vendor/ai-detection/ort.wasm.min.mjs';

const assets = new URL('../vendor/ai-detection/', import.meta.url);
ort.env.wasm.numThreads = 1;
ort.env.wasm.wasmPaths = assets.href;

const loadModel = (file) => ort.InferenceSession.create(new URL(file, assets).href, { executionProviders: ['wasm'] });
const tensor = (data, shape) => new ort.Tensor('float32', data, shape);

async function visualScore(model, rgba) {
    const side = 384;
    const pixels = side * side;
    const means = [0.485, 0.456, 0.406];
    const deviations = [0.229, 0.224, 0.225];
    const input = new Float32Array(pixels * means.length);
    for (let channel = 0; channel < means.length; channel++) {
        for (let pixel = 0; pixel < pixels; pixel++) {
            input[channel * pixels + pixel] = (rgba[pixel * 4 + channel] / 255 - means[channel]) / deviations[channel];
        }
    }
    const result = await model.run({ pixel_values: tensor(input, [1, 3, side, side]) });
    const [logit] = result[model.outputNames[0]].data;
    return 1 / (1 + Math.exp(-logit));
}

async function hasSpeech(model, waveform) {
    const chunkSize = 512;
    const contextSize = 64;
    const input = new Float32Array(contextSize + chunkSize);
    const sampleRate = new ort.Tensor('int64', BigInt64Array.of(16000n), []);
    let state = tensor(new Float32Array(2 * 128), [2, 1, 128]);
    let voicedSamples = 0;

    for (let offset = 0; offset + chunkSize <= waveform.length; offset += chunkSize) {
        input.copyWithin(0, chunkSize);
        input.set(waveform.subarray(offset, offset + chunkSize), contextSize);
        const result = await model.run({ input: tensor(input, [1, input.length]), state, sr: sampleRate });
        state = result.stateN;
        if (result.output.data[0] >= 0.5) {
            voicedSamples += chunkSize;
            if (voicedSamples >= 16000) {
                return true;
            }
        }
    }
    return false;
}

async function speechScore(model, waveform) {
    const peak = waveform.reduce((maximum, sample) => Math.max(maximum, Math.abs(sample)), 0);
    const normalized = waveform.map((sample) => sample / peak);
    const result = await model.run({ waveform: tensor(normalized, [1, 1, normalized.length]) });
    return result.fake_probability.data[0];
}

async function measureSpeech(samples) {
    const vad = await loadModel('vad.onnx');
    const measured = [];
    let detector;
    for (const { data, position } of samples) {
        if (await hasSpeech(vad, data)) {
            detector ??= await loadModel('speech.onnx');
            measured.push({ score: await speechScore(detector, data), position });
        }
    }
    return measured;
}

async function measureVisual(samples) {
    const model = await loadModel('image.onnx');
    const measured = [];
    for (const { data, position } of samples) {
        measured.push({ score: await visualScore(model, data), position });
    }
    return measured;
}

self.addEventListener('message', async ({ data: { type, samples } }) => {
    try {
        const measured = type === 'AUDIO' ? await measureSpeech(samples) : await measureVisual(samples);
        if (measured.length === 0) {
            self.postMessage({ score: null });
            return;
        }
        if (measured.some(({ score }) => !Number.isFinite(score) || score < 0 || score > 1)) {
            throw new Error('Invalid detector score');
        }

        const evidence = type === 'IMAGE' ? measured.slice(1) : measured;
        const strongest = evidence.reduce((highest, sample) => sample.score > highest.score ? sample : highest);
        const score = type === 'IMAGE' ? measured[0].score
            : measured.reduce((total, sample) => total + sample.score, 0) / measured.length;
        self.postMessage({ score, strongest, count: measured.length });
    } catch (error) {
        self.postMessage({ error: error instanceof Error ? error.message : String(error) });
    }
});
