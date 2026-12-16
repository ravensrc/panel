export type Point = { x: number; y: number };
type Size = { width: number; height: number };
type Crop = Point & { zoom: number };

export const sideLength = (image: Size, zoom: number) => Math.min(image.width, image.height) / zoom;

export function centered(image: Size): Crop {
    const side = sideLength(image, 1);
    return { x: (image.width - side) / 2, y: (image.height - side) / 2, zoom: 1 };
}

// Keep the source pixel under the gesture's midpoint as it moves and scales.
export function adjust(image: Size, crop: Crop, from: Point, to: Point, factor: number): Crop {
    const zoom = Math.max(1, Math.min(8, crop.zoom * factor));
    const before = sideLength(image, crop.zoom);
    const after = sideLength(image, zoom);
    return {
        x: Math.max(0, Math.min(image.width - after, crop.x + from.x * before - to.x * after)),
        y: Math.max(0, Math.min(image.height - after, crop.y + from.y * before - to.y * after)),
        zoom,
    };
}
