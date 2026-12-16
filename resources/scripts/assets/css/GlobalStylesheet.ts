import { createGlobalStyle } from 'styled-components/macro';
export default createGlobalStyle`
    input[type=number] { appearance:textfield }
    input[type=number]::-webkit-outer-spin-button,
    input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0 }
`;
