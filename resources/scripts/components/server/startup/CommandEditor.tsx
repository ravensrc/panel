import ConfirmationDialog from '@/components/elements/dialog/ConfirmationDialog';
import React, { useState } from 'react';
import http, { httpErrorToHuman } from '@/api/http';
export default function CommandEditor({
    uuid,
    value,
    refresh,
}: {
    uuid: string;
    value: string;
    refresh: () => Promise<unknown>;
}) {
    const [command, set] = useState(value);
    const [resetOpen, ask] = useState(false);
    const [busy, wait] = useState(false);
    const [message, report] = useState('');
    async function save(reset = false) {
        wait(true);
        report('');
        try {
            const { data } = await http.put('/api/client/servers/' + uuid + '/startup/command', {
                command: reset ? undefined : command,
                reset,
            });
            set(data.command);
            report('Saved.');
            await refresh();
        } catch (e) {
            report(httpErrorToHuman(e));
        } finally {
            wait(false);
        }
    }
    return (
        <div className='command-editor'>
            <ConfirmationDialog
                open={resetOpen}
                title='Restore default command?'
                confirm='Restore default'
                onClose={() => ask(false)}
                onConfirmed={() => {
                    ask(false);
                    save(true);
                }}
            >
                The egg default will replace the saved startup command and discard any unsaved edits.
            </ConfirmationDialog>
            <div className='pair'>
                <span>{command === value ? 'Saved command' : 'Unsaved changes'}</span>
                <span>{command.length} / 4096</span>
            </div>
            <textarea
                aria-label='Startup command'
                maxLength={4096}
                spellCheck={false}
                rows={4}
                disabled={busy}
                value={command}
                onChange={(e) => set(e.target.value)}
            />
            <button className='action' disabled={busy || !command.trim() || command === value} onClick={() => save()}>
                {busy ? 'Saving...' : 'Save command'}
            </button>
            <button className='action quiet' disabled={busy} onClick={() => ask(true)}>
                Restore default
            </button>
            {command !== value && (
                <button className='action quiet' disabled={busy} onClick={() => set(value)}>
                    Discard
                </button>
            )}
            <p role='status'>{message} Changes apply on next restart.</p>
        </div>
    );
}
