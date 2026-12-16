import React from 'react';
import { TriangleAlert } from 'lucide-react';

interface State {
    hasError: boolean;
}

// eslint-disable-next-line @typescript-eslint/ban-types
class ErrorBoundary extends React.Component<React.PropsWithChildren, State> {
    state: State = {
        hasError: false,
    };

    static getDerivedStateFromError() {
        return { hasError: true };
    }

    componentDidCatch(error: Error) {
        console.error(error);
    }

    render() {
        return this.state.hasError ? (
            <section className='screen-feedback' role='alert'>
                <TriangleAlert size={36} aria-hidden />
                <h2>This view could not load</h2>
                <p>Refresh the page to try again.</p>
                <button className='action' onClick={() => window.location.reload()}>
                    Refresh page
                </button>
            </section>
        ) : (
            this.props.children
        );
    }
}

export default ErrorBoundary;
