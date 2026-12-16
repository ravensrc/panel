import React, { forwardRef } from 'react';
import { Form } from 'formik';
import FlashMessageRender from '@/components/FlashMessageRender';
import { Brand, Themes } from '@/components/Brand';

type Props = React.FormHTMLAttributes<HTMLFormElement>;
export default forwardRef<HTMLFormElement, Props>(({ title, children, ...props }, ref) => (
    <main className='auth'>
        <div className='access-bar'>
            <Themes />
            <a href='https://ravensrc.net' className='brand'>
                <Brand />
            </a>
        </div>
        <section className='access-main'>
            <h1>{title}</h1>
            <FlashMessageRender />
            <Form {...props} ref={ref}>
                {children}
            </Form>
        </section>
    </main>
));
