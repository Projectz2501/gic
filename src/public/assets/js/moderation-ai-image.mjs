const coefficientBits = 22;
const coefficientScale = 1 << coefficientBits;

function centreOffset(size, cropSize) {
    // Torchvision's CenterCrop rounds a half-pixel offset to the nearest even integer.
    const gap = size - cropSize;
    return Math.floor(gap / 2) + (gap % 4 === 3 ? 1 : 0);
}

function axisWeights(sourceSize, resizedSize, cropSize) {
    const offset = centreOffset(resizedSize, cropSize);
    const scale = sourceSize / resizedSize;
    const support = Math.max(1, scale);

    return Array.from({ length: cropSize }, (_, index) => {
        const centre = (offset + index + 0.5) * scale;
        const first = Math.max(0, Math.floor(centre - support + 0.5));
        const end = Math.min(sourceSize, Math.floor(centre + support + 0.5));
        const weights = Array.from({ length: end - first }, (_, tap) => (
            1 - Math.abs(first + tap + 0.5 - centre) / support
        ));
        const total = weights.reduce((sum, weight) => sum + weight, 0);
        return { first, weights: weights.map((weight) => Math.round(weight / total * coefficientScale)) };
    });
}

function filterPixel(source, offset, stride, weights, target, targetOffset) {
    // Match Pillow's rounding after each of the horizontal and vertical passes.
    const half = coefficientScale / 2;
    let red = half;
    let green = half;
    let blue = half;
    for (let tap = 0; tap < weights.length; tap++) {
        const pixel = offset + tap * stride;
        red += source[pixel] * weights[tap];
        green += source[pixel + 1] * weights[tap];
        blue += source[pixel + 2] * weights[tap];
    }
    target[targetOffset] = red >> coefficientBits;
    target[targetOffset + 1] = green >> coefficientBits;
    target[targetOffset + 2] = blue >> coefficientBits;
    target[targetOffset + 3] = 255;
}

export function referenceImageCrop(image, cropSize, resizeSize = 440) {
    const width = image.videoWidth ?? image.width;
    const height = image.videoHeight ?? image.height;
    const shortSide = Math.min(width, height);
    const columns = axisWeights(width, Math.floor(resizeSize * width / shortSide), cropSize);
    const rows = axisWeights(height, Math.floor(resizeSize * height / shortSide), cropSize);

    // Only read the source pixels needed for the centre of the resized image.
    const left = columns[0].first;
    const top = rows[0].first;
    const lastColumn = columns[cropSize - 1];
    const lastRow = rows[cropSize - 1];
    const sourceWidth = lastColumn.first + lastColumn.weights.length - left;
    const sourceHeight = lastRow.first + lastRow.weights.length - top;
    const canvas = document.createElement('canvas');
    canvas.width = sourceWidth;
    canvas.height = sourceHeight;
    const context = canvas.getContext('2d', { alpha: false, willReadFrequently: true });
    context.drawImage(image, -left, -top);
    const source = context.getImageData(0, 0, sourceWidth, sourceHeight).data;

    const rowBytes = cropSize * 4;
    const sourceRowBytes = sourceWidth * 4;
    const horizontal = new Uint8ClampedArray(sourceHeight * rowBytes);
    for (let y = 0; y < sourceHeight; y++) {
        for (let x = 0; x < cropSize; x++) {
            const { first, weights } = columns[x];
            const offset = y * sourceRowBytes + (first - left) * 4;
            filterPixel(source, offset, 4, weights, horizontal, y * rowBytes + x * 4);
        }
    }

    const result = new Uint8ClampedArray(cropSize * rowBytes);
    for (let y = 0; y < cropSize; y++) {
        const { first, weights } = rows[y];
        for (let x = 0; x < cropSize; x++) {
            const offset = (first - top) * rowBytes + x * 4;
            filterPixel(horizontal, offset, rowBytes, weights, result, y * rowBytes + x * 4);
        }
    }
    return result;
}
