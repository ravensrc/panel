import { TriangleAlertIcon, ShieldAlertIcon } from 'lucide-react';
import React from 'react';
import classNames from 'classnames';

interface AlertProps {
    type: 'warning' | 'danger';
    className?: string;
    children: React.ReactNode;
}

export default ({ type, className, children }: AlertProps) => {
    return (
        <div
            role='alert'
            className={classNames(
                'flex items-center border text-gray-50 rounded-lg px-4 py-3',
                {
                    ['border-red-500 bg-red-500/10']: type === 'danger',
                    ['border-yellow-500 bg-yellow-500/10']: type === 'warning',
                },
                className
            )}
        >
            {type === 'danger' ? (
                <ShieldAlertIcon className={'w-6 h-6 text-red-400 mr-2'} />
            ) : (
                <TriangleAlertIcon className={'w-6 h-6 text-yellow-500 mr-2'} />
            )}
            {children}
        </div>
    );
};
