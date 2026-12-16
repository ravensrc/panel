import React, { useLayoutEffect, useRef, useState } from 'react';
import { Minus, Plus, RotateCcw } from 'lucide-react';
import { adjust, centered, Point, sideLength } from './cropGeometry';

const center = { x: 0.5, y: 0.5 };

function gesture(points: Map<number, Point>) {
    const [a, b] = Array.from(points.values());
    return b
        ? {
              point: { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 },
              span: Math.max(0.01, Math.hypot(a.x - b.x, a.y - b.y)),
          }
        : { point: a, span: 1 };
}

export default function AvatarCrop({
    image,
    canvasRef,
}: {
    image: HTMLImageElement;
    canvasRef: React.RefObject<HTMLCanvasElement>;
}) {
    const [crop, setCrop] = useState(() => centered(image));
    const pointers = useRef(new Map<number, Point>());
    function point(event: { clientX: number; clientY: number }) {
        const rect = canvasRef.current!.getBoundingClientRect();
        return { x: (event.clientX - rect.left) / rect.width, y: (event.clientY - rect.top) / rect.height };
    }
    function zoom(factor: number) {
        setCrop((old) => adjust(image, old, center, center, factor));
    }
    useLayoutEffect(() => {
        const canvas = canvasRef.current!;
        const ctx = canvas.getContext('2d')!;
        const side = sideLength(image, crop.zoom);
        ctx.clearRect(0, 0, 384, 384);
        ctx.drawImage(image, crop.x, crop.y, side, side, 0, 0, 384, 384);
    }, [image, canvasRef, crop]);

    useLayoutEffect(() => {
        const canvas = canvasRef.current!;
        function wheel(event: WheelEvent) {
            event.preventDefault();
            const anchor = point(event);
            const delta = event.deltaY * (event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? 300 : 1);
            const factor = Math.exp(-Math.max(-200, Math.min(200, delta)) * 0.002);
            setCrop((old) => adjust(image, old, anchor, anchor, factor));
        }
        canvas.addEventListener('wheel', wheel, { passive: false });
        return () => canvas.removeEventListener('wheel', wheel);
    }, [image, canvasRef]);

    return (
        <div className='avatar-crop'>
            <canvas
                width={384}
                height={384}
                ref={canvasRef}
                tabIndex={0}
                aria-label='Profile picture crop. Use arrow keys to move and plus or minus to zoom.'
                onPointerDown={(event) => {
                    if (event.button !== 0 || pointers.current.size >= 2) return;
                    event.currentTarget.setPointerCapture(event.pointerId);
                    pointers.current.set(event.pointerId, point(event));
                }}
                onPointerMove={(event) => {
                    const active = pointers.current;
                    if (!active.has(event.pointerId)) return;
                    const from = gesture(active);
                    active.set(event.pointerId, point(event));
                    const to = gesture(active);
                    setCrop((old) => adjust(image, old, from.point, to.point, to.span / from.span));
                }}
                onLostPointerCapture={(event) => pointers.current.delete(event.pointerId)}
                onPointerCancel={(event) => pointers.current.delete(event.pointerId)}
                onPointerUp={(event) => pointers.current.delete(event.pointerId)}
                onKeyDown={(event) => {
                    const x = event.key === 'ArrowLeft' ? -0.04 : event.key === 'ArrowRight' ? 0.04 : 0;
                    const y = event.key === 'ArrowUp' ? -0.04 : event.key === 'ArrowDown' ? 0.04 : 0;
                    if (x || y) setCrop((old) => adjust(image, old, center, { x: center.x + x, y: center.y + y }, 1));
                    else if (event.key === '+' || event.key === '=') zoom(1.2);
                    else if (event.key === '-') zoom(1 / 1.2);
                    else return;
                    event.preventDefault();
                }}
            />
            <div className='crop-tools'>
                <button type='button' aria-label='Zoom out' disabled={crop.zoom <= 1} onClick={() => zoom(1 / 1.2)}>
                    <Minus size={17} />
                </button>
                <span>{Math.round(crop.zoom * 100)}%</span>
                <button type='button' aria-label='Zoom in' disabled={crop.zoom >= 8} onClick={() => zoom(1.2)}>
                    <Plus size={17} />
                </button>
                <button type='button' onClick={() => setCrop(centered(image))}>
                    <RotateCcw size={15} /> Reset
                </button>
            </div>
        </div>
    );
}
