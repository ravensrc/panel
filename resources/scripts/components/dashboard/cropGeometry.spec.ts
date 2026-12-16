import { adjust, centered } from './cropGeometry';

const image = { width: 800, height: 400 };
const center = { x: 0.5, y: 0.5 };

it('centers the largest square in either orientation', () => {
    expect(centered(image)).toEqual({ x: 200, y: 0, zoom: 1 });
    expect(centered({ width: 400, height: 800 })).toEqual({ x: 0, y: 200, zoom: 1 });
});

it('keeps the pixel under a moving pinch midpoint', () => {
    const target = { x: 0.25, y: 0.75 };
    const crop = adjust(image, centered(image), center, target, 2);
    expect(crop).toEqual({ x: 350, y: 50, zoom: 2 });
    expect(adjust(image, crop, target, center, 0.5)).toEqual(centered(image));
});

it('clamps movement and zoom to avoid blank edges', () => {
    const crop = adjust(image, centered(image), center, { x: 20, y: -20 }, 50);
    expect(crop).toEqual({ x: 0, y: 350, zoom: 8 });
    expect(adjust(image, crop, center, { x: -20, y: 20 }, 0.001)).toEqual({ x: 400, y: 0, zoom: 1 });
});
