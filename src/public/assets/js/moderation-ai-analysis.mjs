import { referenceImageCrop } from './moderation-ai-image.mjs';

const imageSize = 384;
const sampleRate = 16000;
const audioWindow = 3 * sampleRate;
const sampleLimit = 12;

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

function visualSample(source, readPixels, position) {
    const width = source.videoWidth ?? source.width;
    const height = source.videoHeight ?? source.height;
    const alternate = Math.min(width, height) >= imageSize
        ? readPixels(source, Math.floor((width - imageSize) / 2), Math.floor((height - imageSize) / 2), imageSize)
        : referenceImageCrop(source, imageSize, imageSize);
    return { data: referenceImageCrop(source, imageSize), alternate, position };
}

async function imageSamples(blob) {
    const image = await createImageBitmap(blob);
    try {
        const readPixels = pixelReader();
        const { width, height } = image;
        const shortSide = Math.min(width, height);
        const size = Math.max(1, Math.floor(shortSide * 2 / 3));
        // Positions follow the same row-major order as the result grid.
        const samples = [visualSample(image, readPixels, 4)];
        for (const position of [0, 1, 2, 3, 5, 6, 7, 8]) {
            const x = Math.round((width - size) * (position % 3) / 2);
            const y = Math.round((height - size) * Math.floor(position / 3) / 2);
            const region = await createImageBitmap(image, x, y, size, size);
            try {
                samples.push({ data: referenceImageCrop(region, imageSize), position });
            } finally {
                region.close();
            }
        }
        return samples;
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
        const samples = [];
        const readPixels = pixelReader();
        for (let index = 0; index < count; index++) {
            const position = (index + 0.5) * video.duration / count;
            await videoEvent(video, 'seeked', () => { video.currentTime = position; });
            samples.push(visualSample(video, readPixels, position));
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
    const workerUrl = new URL('./moderation-ai-worker.mjs', import.meta.url);
    workerUrl.search = new URL(import.meta.url).search;
    const worker = new Worker(workerUrl, { type: 'module' });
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
            const buffers = samples.flatMap(({ data, alternate }) =>
                alternate ? [data.buffer, alternate.buffer] : [data.buffer]);
            worker.postMessage({ type, samples }, buffers);
        });
    } finally {
        clearTimeout(timeout);
        worker.terminate();
    }
}

const sampleMedia = { IMAGE: imageSamples, VIDEO: videoSamples, AUDIO: audioSamples };
const interpolate = (message, values) => message.replace(/\{(\w+)\}/g, (_, key) => values[key]);

function severity(score) {
    const percentage = Math.round(score * 100);
    if (percentage >= 65) return 'high';
    if (percentage >= 35) return 'moderate';
    return 'low';
}

function renderRegions(grid, measured, labels, percent) {
    grid.hidden = false;
    for (const { position, score } of measured.sort((a, b) => a.position - b.position)) {
        const cell = document.createElement('span');
        cell.dataset.level = severity(score);
        cell.title = labels.regions[position];
        const name = document.createElement('span');
        name.className = 'visually-hidden';
        name.textContent = cell.title + ' ';
        cell.append(name, percent.format(score));
        grid.append(cell);
    }
}

function showResult(panel, output, labels, result, percent) {
    const { score, strongest, measured } = result;
    const type = panel.dataset.mediaType;
    const content = panel.querySelector('[data-analysis-template]').content.cloneNode(true);
    const gauge = content.querySelector('.ai-gauge');
    const level = severity(score);
    gauge.dataset.level = level;
    gauge.style.setProperty('--score-angle', `${score * 180}deg`);
    gauge.querySelector('.ai-percentage').textContent = percent.format(score);
    gauge.querySelector('.ai-score-label').textContent = labels.scope[type];

    const heading = content.querySelector('.ai-severity');
    const peakLevel = severity(strongest.score);
    if (peakLevel === 'high' && level !== 'high') {
        heading.dataset.level = peakLevel;
        heading.textContent = type === 'IMAGE' ? labels.localHigh : labels.sampleHigh;
    } else {
        heading.dataset.level = level;
        heading.textContent = labels[level];
    }
    content.querySelector('[data-analysis-detail]').textContent = interpolate(labels.details[type], {
        count: measured.length, total: result.total,
    });

    const peak = content.querySelector('[data-analysis-peak]');
    peak.dataset.level = peakLevel;
    const values = { peak: percent.format(strongest.score) };
    if (type === 'IMAGE') {
        values.region = labels.regions[strongest.position];
        renderRegions(content.querySelector('.ai-regions'), measured, labels, percent);
    } else {
        const time = Math.floor(strongest.position);
        values.time = `${Math.floor(time / 60)}:${String(time % 60).padStart(2, '0')}`;
    }
    peak.textContent = interpolate(labels.peak[type], values);
    output.replaceChildren(content);
}

for (const panel of document.querySelectorAll('[data-ai-analysis]')) {
    const { mediaUrl, mediaType, messages } = panel.dataset;
    const labels = JSON.parse(messages);
    const button = panel.querySelector('[data-analyze-media]');
    const output = panel.querySelector('[data-analysis-result]');
    const percent = new Intl.NumberFormat(document.documentElement.lang, { style: 'percent' });

    button.addEventListener('click', async () => {
        button.disabled = true;
        output.dataset.state = 'working';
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
                output.dataset.state = 'notice';
                output.textContent = labels.unreadable;
                return;
            }

            const result = await infer(mediaType, samples);
            if (result.score === null) {
                output.dataset.state = 'notice';
                output.textContent = labels.noSpeech;
                return;
            }
            output.dataset.state = 'scored';
            showResult(panel, output, labels, result, percent);
        } catch (error) {
            console.warn('GIC could not complete AI analysis.', error);
            output.dataset.state = 'notice';
            output.textContent = labels.unavailable;
        } finally {
            button.disabled = false;
        }
    });
}
