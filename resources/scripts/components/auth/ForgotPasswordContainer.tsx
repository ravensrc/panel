import * as React from 'react';
import { Link } from 'react-router-dom';
import requestPasswordResetEmail from '@/api/auth/requestPasswordResetEmail';
import LoginFormContainer from '@/components/auth/LoginFormContainer';
import Field from '@/components/elements/Field';
import { Formik, FormikHelpers } from 'formik';
import { object, string } from 'yup';
import tw from 'twin.macro';
import Button from '@/components/elements/Button';
import useFlash from '@/plugins/useFlash';
import useCaptcha from './useCaptcha';

interface Values {
    email: string;
}

export default () => {
    const { captcha, withCaptcha } = useCaptcha();
    const { addFlash } = useFlash();

    const handleSubmission = ({ email }: Values, { resetForm }: FormikHelpers<Values>) =>
        withCaptcha(async (token) => {
            const message = await requestPasswordResetEmail(email, token);
            resetForm();
            addFlash({ type: 'success', title: 'Success', message });
        });

    return (
        <Formik
            onSubmit={handleSubmission}
            initialValues={{ email: '' }}
            validationSchema={object().shape({
                email: string()
                    .email('A valid email address must be provided to continue.')
                    .required('A valid email address must be provided to continue.'),
            })}
        >
            {({ isSubmitting }) => (
                <LoginFormContainer title={'Forgot password?'}>
                    <Field
                        light
                        label={'Email'}
                        description={
                            'Enter your account email address to receive instructions on resetting your password.'
                        }
                        name={'email'}
                        disabled={isSubmitting}
                        type={'email'}
                    />
                    <div css={tw`mt-6`}>
                        <Button type={'submit'} size={'xlarge'} disabled={isSubmitting} isLoading={isSubmitting}>
                            Send Email
                        </Button>
                    </div>
                    {captcha}
                    <div css={tw`mt-6 text-center`}>
                        <Link to={'/auth/login'}>Back to sign in</Link>
                    </div>
                </LoginFormContainer>
            )}
        </Formik>
    );
};
