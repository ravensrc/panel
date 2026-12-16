import { css, CSSObject, Interpolation } from 'styled-components';

const widths = { xs: 0, sm: 640, md: 768, lg: 1024, xl: 1280 };

export const breakpoint =
    (size: keyof typeof widths) =>
    (strings: TemplateStringsArray, ...values: Array<Interpolation<object> | CSSObject>) =>
        css`
            @media (min-width: ${widths[size]}px) {
                ${css(strings, ...values)}
            }
        `;
