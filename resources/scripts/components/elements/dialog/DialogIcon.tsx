import React, { useContext, useEffect } from 'react';
import { CheckIcon, TriangleAlertIcon, InfoIcon, ShieldAlertIcon } from 'lucide-react';
import classNames from 'classnames';
import { DialogContext, DialogIconProps, styles } from './';

const icons = {
    danger: ShieldAlertIcon,
    warning: TriangleAlertIcon,
    success: CheckIcon,
    info: InfoIcon,
};

export default ({ type, position, className }: DialogIconProps) => {
    const { setIcon, setIconPosition } = useContext(DialogContext);

    useEffect(() => {
        const Icon = icons[type];

        setIcon(
            <div className={classNames(styles.dialog_icon, styles[type], className)}>
                <Icon className={'w-6 h-6'} />
            </div>
        );
    }, [type, className]);

    useEffect(() => {
        setIconPosition(position);
    }, [position]);

    return null;
};
