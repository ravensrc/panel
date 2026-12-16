import React, { useState, useRef } from 'react';
import AvatarCrop from './AvatarCrop';
import { Dialog } from '@/components/elements/dialog';
import Avatar from '@/components/Avatar';
import ConfirmationDialog from '@/components/elements/dialog/ConfirmationDialog';
import { UploadCloud } from 'lucide-react';
import http, { httpErrorToHuman } from '@/api/http';
export default function Identity({ custom, changed }: { custom: boolean; changed: () => void }) {
    const [remove, ask] = useState(false);
    const [progress, update] = useState(0);
    const [drag, setDrag] = useState(false);
    const [busy, setBusy] = useState(false);
    const [message, setMessage] = useState('');
    const [picture, setPicture] = useState<HTMLImageElement>();
    const canvas = useRef<HTMLCanvasElement>(null);
    const file = useRef<HTMLInputElement>(null);
    function preview(image?: File) {
        if (!image) return;
        setPicture(undefined);
        if (!['image/jpeg', 'image/webp', 'image/png'].includes(image.type) || image.size > 4194304) {
            setMessage('Choose a PNG, JPEG or WebP file up to 4 MB.');
            return;
        }
        const url = URL.createObjectURL(image);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(url);
            if (img.width * img.height > 10000000 || Math.min(img.width, img.height) < 32) {
                setMessage('Choose a picture between 32 pixels per side and 10 megapixels.');
                return;
            }
            setPicture(img);

            setMessage('');
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            setMessage('Could not read that image.');
        };
        img.src = url;
    }
    async function avatar(remove = false) {
        if (remove) await http.delete('/profile/avatar');
        else {
            const blob = await new Promise<Blob | null>((done) => canvas.current!.toBlob(done, 'image/png'));
            if (!blob) throw new Error('Image conversion failed.');
            const form = new FormData();
            form.append('avatar', blob, 'avatar.png');
            await http.post('/profile/avatar', form, {
                headers: { 'Content-Type': 'multipart/form-data' },
                onUploadProgress: (e) => update(e.total ? Math.round((100 * e.loaded) / e.total) : 0),
            });
        }
        window.dispatchEvent(new Event('avatar-updated'));
        setPicture(undefined);
        if (file.current) file.current.value = '';
    }
    async function save(reset = false) {
        setBusy(true);
        update(0);
        setMessage('');
        try {
            await avatar(reset);
            changed();
            setMessage(reset ? 'Custom picture removed.' : 'Picture saved.');
        } catch (e) {
            setMessage(httpErrorToHuman(e) || 'Could not save your picture.');
        } finally {
            setBusy(false);
        }
    }
    return (
        <div
            className={'picture-edit' + (drag ? ' dragging' : '')}
            onDragOver={(e) => {
                e.preventDefault();
                setDrag(true);
            }}
            onDragLeave={() => setDrag(false)}
            onDrop={(e) => {
                e.preventDefault();
                setDrag(false);
                if (!busy) preview(e.dataTransfer.files[0]);
            }}
        >
            <ConfirmationDialog
                title='Remove profile picture?'
                confirm='Remove'
                open={remove}
                onClose={() => ask(false)}
                onConfirmed={() => {
                    ask(false);
                    save(true);
                }}
            >
                The configured fallback image will appear instead.
            </ConfirmationDialog>
            <Dialog
                open={!!picture}
                onClose={() => {
                    if (!busy) {
                        setPicture(undefined);
                        setMessage('');
                    }
                }}
                title='Adjust profile picture'
                description='Drag to reposition. Scroll or pinch to zoom.'
                preventExternalClose={busy}
                hideCloseIcon={busy}
            >
                {picture && (
                    <fieldset disabled={busy} className='crop-field'>
                        <AvatarCrop image={picture} canvasRef={canvas} />
                    </fieldset>
                )}
                {busy && <progress aria-label='Upload progress' max={100} value={progress} />}
                <div role='status'>{message}</div>
                <div className='crop-actions'>
                    <button
                        type='button'
                        className='action quiet'
                        disabled={busy}
                        onClick={() => {
                            setPicture(undefined);
                            setMessage('');
                        }}
                    >
                        Cancel
                    </button>
                    <button type='button' className='action' disabled={busy} onClick={() => save()}>
                        Save picture
                    </button>
                </div>
            </Dialog>
            <div className='picture-thumb'>
                <Avatar.User />
            </div>
            <div className='picture-actions'>
                <b>Profile picture</b>
                <input
                    hidden
                    type='file'
                    accept='image/png,image/jpeg,image/webp'
                    ref={file}
                    onChange={(e) => {
                        preview(e.target.files?.[0]);
                        e.target.value = '';
                    }}
                />
                <p>Drop a PNG, JPEG or WebP here, up to 4 MB.</p>
                <div className='setting-actions'>
                    <button
                        type='button'
                        className='action quiet'
                        disabled={busy}
                        onClick={() => file.current?.click()}
                    >
                        <UploadCloud size={15} /> Change picture
                    </button>
                    {custom && (
                        <button className='text-action' disabled={busy} onClick={() => ask(true)}>
                            Remove
                        </button>
                    )}
                </div>
                {!picture && <div role='status'>{message}</div>}
            </div>
        </div>
    );
}
