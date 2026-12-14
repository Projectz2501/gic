import { referenceImageCrop } from './moderation-ai-image.mjs';

const imageSize = 384;
const sampleRate = 16000;
const audioWindow = 3 * sampleRate;
const sampleLimit = 5;

function pixelReader() {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = imageSize;
    const context = canvas.getContext('2d', { alpha: false, willReadFrequently: true });

    return (source, x, y, size) => {
        context.fillRect(0, 0, imageSize, imageSize);
        context.drawImage(source, x, y, size, size, 0, 0, imageSize, imageSize);
        return context.getImageData(0, 0, imageSize, imageSize).data;
    };
}

function centreCrop(readPixels, source, width, height) {
    // The visual model resizes the short edge to 440 pixels before cropping to 384.
    const size = Math.min(width, height) * imageSize / 440;
    return readPixels(source, (width - size) / 2, (height - size) / 2, size);
}

async function imageSamples(blob) {
    const image = await createImageBitmap(blob);
    try {
        const readPixels = pixelReader();
        const { width, height } = image;
        const size = Math.min(width, height) * 2 / 3;
        const corners = [[0, 0], [width - size, 0], [0, height - size], [width - size, height - size]];
        return [
            { data: referenceImageCrop(image, imageSize) },
            ...corners.map(([x, y], position) => ({ data: readPixels(image, x, y, size), position })),
        ];
    } finally {
        image.close();
    }
}

async function videoEvent(video, event, start) {
    const listeners = new AbortController();
    const { signal } = listeners;
    let timeout;
    try {
        await new Promise((resolve, reject) => {
            video.addEventListener(event, resolve, { signal });
            video.addEventListener('error', () => reject(new Error('Video decoding failed')), { signal });
            timeout = setTimeout(() => reject(new Error('Video decoding timed out')), 15000);
            start();
        });
    } finally {
        clearTimeout(timeout);
        listeners.abort();
    }
}

async function videoSamples(blob) {
    const video = document.createElement('video');
    const url = URL.createObjectURL(blob);
    video.muted = true;
    video.preload = 'metadata';
    try {
        await videoEvent(video, 'loadedmetadata', () => { video.src = url; });
        if (!Number.isFinite(video.duration) || video.duration <= 0 || !video.videoWidth || !video.videoHeight) {
            throw new Error('Video has no seekable frames');
        }

        const count = Math.min(sampleLimit, Math.ceil(video.duration));
        const readPixels = pixelReader();
        const samples = [];
        for (let index = 0; index < count; index++) {
            const position = (index + 0.5) * video.duration / count;
            await videoEvent(video, 'seeked', () => { video.currentTime = position; });
            samples.push({ data: centreCrop(readPixels, video, video.videoWidth, video.videoHeight), position });
        }
        return samples;
    } finally {
        video.removeAttribute('src');
        video.load();
        URL.revokeObjectURL(url);
    }
}

async function audioSamples(blob) {
    const context = new OfflineAudioContext(1, 1, sampleRate);
    const audio = await context.decodeAudioData(await blob.arrayBuffer());
    const channels = Array.from({ length: audio.numberOfChannels }, (_, index) => audio.getChannelData(index));
    const count = Math.min(sampleLimit, Math.ceil(audio.length / audioWindow));
    return Array.from({ length: count }, (_, index) => {
        const offset = count === 1 ? 0 : Math.round(index * (audio.length - audioWindow) / (count - 1));
        const data = new Float32Array(audioWindow);
        for (const channel of channels) {
            const slice = channel.subarray(offset, offset + audioWindow);
            for (let sample = 0; sample < slice.length; sample++) {
                data[sample] += slice[sample] / channels.length;
            }
        }
        return { data, position: offset / sampleRate };
    });
}

async function infer(type, samples) {
    const worker = new Worker(new URL('./moderation-ai-worker.mjs', import.meta.url), { type: 'module' });
    let timeout;
    try {
        return await new Promise((resolve, reject) => {
            timeout = setTimeout(() => reject(new Error('Inference timed out')), 90000);
            worker.addEventListener('error', (event) => {
                reject(event.error ?? new Error(event.message || 'Analysis worker could not start'));
            });
            worker.addEventListener('messageerror', reject);
            worker.addEventListener('message', ({ data }) => {
                if (data.error) {
                    reject(new Error(data.error));
                    return;
                }
                resolve(data);
            });
            worker.postMessage({ type, samples }, samples.map(({ data }) => data.buffer));
        });
    } finally {
        clearTimeout(timeout);
        worker.terminate();
    }
}

const sampleMedia = { IMAGE: imageSamples, VIDEO: videoSamples, AUDIO: audioSamples };
const describeResult = { IMAGE: 'image', VIDEO: 'video', AUDIO: 'audio' };
const interpolate = (message, values) => message.replace(/\{(\w+)\}/g, (_, key) => values[key]);

for (const panel of document.querySelectorAll('[data-ai-analysis]')) {
    const { mediaUrl, mediaType, messages } = panel.dataset;
    const labels = JSON.parse(messages);
    const button = panel.querySelector('[data-analyze-media]');
    const output = panel.querySelector('[data-analysis-result]');
    const percent = new Intl.NumberFormat(document.documentElement.lang, { style: 'percent' });

    button.addEventListener('click', async () => {
        button.disabled = true;
        output.textContent = labels.working;
        try {
            const response = await fetch(mediaUrl, {
                mode: 'same-origin', credentials: 'same-origin', redirect: 'error', signal: AbortSignal.timeout(30000),
            });
            if (!response.ok) {
                throw new Error(`Could not fetch review media (HTTP ${response.status})`);
            }

            let samples;
            try {
                samples = await sampleMedia[mediaType](await response.blob());
            } catch {
                output.textContent = labels.unreadable;
                return;
            }

            const result = await infer(mediaType, samples);
            if (result.score === null) {
                output.textContent = labels.noSpeech;
                return;
            }

            const { position, score } = result.strongest;
            const time = Math.floor(position);
            const heading = document.createElement('strong');
            heading.textContent = interpolate(labels.score, { score: percent.format(result.score) });
            const detail = document.createElement('p');
            detail.className = 'text-body-secondary mb-0';
            detail.textContent = interpolate(labels[describeResult[mediaType]], {
                count: result.count,
                peak: percent.format(score),
                region: labels.regions[position],
                time: `${Math.floor(time / 60)}:${String(time % 60).padStart(2, '0')}`,
            });
            output.replaceChildren(heading, detail);
        } catch (error) {
            console.warn('GIC could not complete AI analysis.', error);
            output.textContent = labels.unavailable;
        } finally {
            button.disabled = false;
        }
    });
}
