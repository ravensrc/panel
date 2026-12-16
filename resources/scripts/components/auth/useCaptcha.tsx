import React, { useEffect, useRef } from 'react';
import { useStoreState } from 'easy-peasy';
import Reaptcha from 'reaptcha';
import { httpErrorToHuman } from '@/api/http';
import useFlash from '@/plugins/useFlash';

const failed = 'Verification failed. Check that reCAPTCHA can load and try again.';
const expired = 'Verification expired. Please try again.';

export default function useCaptcha() {
    const widget = useRef<Reaptcha>(null);
    const pending = useRef<(token?: string, error?: string) => void>();
    const busy = useRef(false);
    const { enabled, siteKey } = useStoreState((state) => state.settings.data!.recaptcha);
    const { clearFlashes, addError } = useFlash();

    useEffect(() => {
        clearFlashes();
        return () => pending.current?.();
    }, []);

    // Reaptcha registers its callbacks once. Resolve the original submission instead
    // of submitting Formik again before React has committed the CAPTCHA result.
    const verify = (instance: Reaptcha) =>
        new Promise<string | undefined>((resolve, reject) => {
            const timer = setTimeout(() => pending.current?.(undefined, expired), 90000);
            const finish = (token?: string, error?: string) => {
                if (pending.current !== finish) return;
                pending.current = undefined;
                clearTimeout(timer);
                if (error) reject(new Error(error));
                else resolve(token);
            };
            pending.current = finish;
            instance.execute().catch(() => finish(undefined, failed));
        });

    const withCaptcha = async (submit: (token: string) => Promise<void>) => {
        if (busy.current) return;
        busy.current = true;
        clearFlashes();
        const instance = widget.current;
        try {
            if (enabled && !instance) throw new Error(failed);
            const token = enabled && instance ? await verify(instance) : '';
            if (token !== undefined) await submit(token);
        } catch (error) {
            addError({ message: error instanceof Error ? httpErrorToHuman(error) || failed : failed });
        } finally {
            busy.current = false;
            if (instance && widget.current === instance) {
                instance.reset().catch(() => console.warn('Unable to reset reCAPTCHA.'));
            }
        }
    };

    const captcha = enabled && (
        <Reaptcha
            ref={widget}
            size={'invisible'}
            sitekey={siteKey || '_invalid_key'}
            onVerify={(token) => (token ? pending.current?.(token) : pending.current?.(undefined, failed))}
            onExpire={() => pending.current?.(undefined, expired)}
            onError={() => pending.current?.(undefined, failed)}
        />
    );

    return { captcha, withCaptcha };
}
