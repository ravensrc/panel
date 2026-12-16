import { useStoreState } from 'easy-peasy';
import React from 'react';
import { Moon, Sun, Monitor } from 'lucide-react';
export const useBrandName = () => useStoreState((state) => state.settings.data?.name) || 'RavenSRC';
export const Brand = () => {
    const name = useBrandName();
    return (
        <>
            <svg xmlns='http://www.w3.org/2000/svg' viewBox='232 268 628 523' aria-hidden='true'>
                <path
                    fill='currentColor'
                    fillRule='evenodd'
                    d='
    M 266 268
    L 582 268
    L 695 350
    L 613 415
    L 672 453
    L 596 515
    L 631 637
    L 437 791
    L 412 624
    L 535 476
    L 235 656
    L 323 512
    L 557 447
    L 456 362
    L 232 518
    L 374 336
    L 412 330
    Z
    M 438 319
    L 642 355
    L 590 388
    L 573 362
    Z
  '
                />

                <path fill='currentColor' d='M 319 646 L 412 630 L 412 744 Z' />

                <path fill='var(--second)' d='M 613 415 Q 734 382 860 453 L 672 453 Z' />

                <path fill='var(--third)' d='M 695 350 Q 795 382 860 453 Q 734 382 613 415 Z' />
            </svg>
            <span title={name}>{name}</span>
        </>
    );
};
const modes = { dark: Moon, light: Sun, system: Monitor };
export const Themes = () => (
    <div role='group' aria-label='Colour theme' className='themes'>
        {Object.entries(modes).map(([mode, Icon]) => (
            <button
                key={mode}
                type='button'
                data-mode={mode}
                aria-label={mode + ' theme'}
                title={mode + ' theme'}
                aria-pressed={(document.documentElement.dataset.mode || 'dark') === mode}
            >
                <Icon size={16} />
            </button>
        ))}
    </div>
);
