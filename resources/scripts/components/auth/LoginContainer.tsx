import { signInWithPasskey } from '@/api/auth/passkeys';
import useFlash from '@/plugins/useFlash';
import React from 'react';
import { Link, RouteComponentProps } from 'react-router-dom';
import login from '@/api/auth/login';
import LoginFormContainer from '@/components/auth/LoginFormContainer';
import { Field as FormikField, Formik } from 'formik';
import { object, string } from 'yup';
import Field from '@/components/elements/Field';
import { Fingerprint } from 'lucide-react';
import Button from '@/components/elements/Button';
import useCaptcha from './useCaptcha';

interface Values {
    username: string;
    password: string;
    remember: boolean;
}

const LoginContainer = ({ history }: RouteComponentProps) => {
    const [waiting, setWaiting] = React.useState(false);
    const { addError, clearFlashes } = useFlash();
    async function passkey(remember: boolean) {
        clearFlashes();
        setWaiting(true);
        try {
            const response = await signInWithPasskey(remember);
            if (response.complete) window.location.assign(response.intended || '/');
            else history.replace('/auth/login/checkpoint', { token: response.confirmation_token });
        } catch (error) {
            addError({
                message:
                    error instanceof DOMException
                        ? 'Passkey request cancelled or unavailable.'
                        : error instanceof Error && !('response' in error)
                        ? error.message
                        : 'Passkey sign-in failed. Please try again.',
            });
        } finally {
            setWaiting(false);
        }
    }
    const { captcha, withCaptcha } = useCaptcha();

    const onSubmit = (values: Values) =>
        withCaptcha(async (token) => {
            const response = await login({ ...values, recaptchaData: token });
            if (response.complete) {
                window.location.assign(response.intended || '/');
                return;
            }

            history.replace('/auth/login/checkpoint', { token: response.confirmationToken });
        });

    return (
        <Formik
            onSubmit={onSubmit}
            initialValues={{ username: '', password: '', remember: false }}
            validationSchema={object().shape({
                username: string().required('A username or email must be provided.'),
                password: string().required('Please enter your account password.'),
            })}
        >
            {({ isSubmitting, values }) => (
                <LoginFormContainer title='Sign in'>
                    <button
                        className='passkey'
                        type='button'
                        disabled={waiting || isSubmitting}
                        onClick={() => passkey(values.remember)}
                    >
                        <Fingerprint size={17} />
                        {waiting ? 'Checking passkey...' : 'Sign in with a passkey'}
                    </button>
                    <div className='divider'>or use your password</div>
                    <Field
                        type='text'
                        label='Email or username'
                        name='username'
                        autoComplete='username'
                        disabled={isSubmitting || waiting}
                    />
                    <div className='password-field'>
                        <div>
                            <label htmlFor='password'>Password</label>
                            <Link to='/auth/password'>Forgot password?</Link>
                        </div>
                        <Field
                            type='password'
                            name='password'
                            autoComplete='current-password'
                            disabled={isSubmitting || waiting}
                        />
                    </div>
                    <label className='remember'>
                        <FormikField type='checkbox' name='remember' disabled={isSubmitting || waiting} /> Remember me
                    </label>
                    <Button type='submit' size='xlarge' isLoading={isSubmitting} disabled={isSubmitting || waiting}>
                        Sign in
                    </Button>
                    {captcha}
                </LoginFormContainer>
            )}
        </Formik>
    );
};

export default LoginContainer;
