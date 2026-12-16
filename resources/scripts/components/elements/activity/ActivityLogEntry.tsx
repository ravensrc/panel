import React from 'react';
import { Link } from 'react-router-dom';
import Tooltip from '@/components/elements/tooltip/Tooltip';
import { format, formatDistanceToNowStrict } from 'date-fns';
import { ActivityLog } from '@definitions/user';
import ActivityLogMetaButton from '@/components/elements/activity/ActivityLogMetaButton';
import { FolderOpenIcon, TerminalIcon, ShieldCheck, Server, User, Activity } from 'lucide-react';
import classNames from 'classnames';
import style from './style.module.css';

import useLocationHash from '@/plugins/useLocationHash';

interface Props {
    activity: ActivityLog;
    resource?: string;
    children?: React.ReactNode;
}

export default ({ activity, resource, children }: Props) => {
    const { pathTo } = useLocationHash();
    const label = activity.event
        .split(':')
        .pop()!
        .replace(/[._-]+/g, ' ')
        .replace(/^./, (v) => v.toUpperCase());
    const actor = activity.relationships.actor;
    const group = activity.event.split(':')[0];
    const [category, Icon] =
        group === 'auth'
            ? (['Security', ShieldCheck] as const)
            : group === 'server'
            ? (['Server', Server] as const)
            : group === 'user'
            ? (['Account', User] as const)
            : (['System', Activity] as const);

    return (
        <div className='event-row group'>
            <div className='event-category'>
                <Icon size={16} />
                {category}
            </div>
            <div className='event-body'>
                <div style={{ minWidth: 0, flex: 1 }}>
                    <div className='flex flex-wrap items-center'>
                        <Tooltip placement={'top'} content={actor?.email || 'System User'}>
                            <span>{actor?.username || 'System'}</span>
                        </Tooltip>
                        <span className={'text-gray-400'}>&nbsp;&mdash;&nbsp;</span>
                        <Link
                            to={`#${pathTo({ event: activity.event })}`}
                            className={'transition-colors duration-75 active:text-neutral-300 hover:text-neutral-300'}
                        >
                            {activity.description || label}
                        </Link>
                        <div className={classNames(style.icons, 'group-hover:text-gray-300')}>
                            {activity.isApi && (
                                <Tooltip placement={'top'} content={'Using API Key'}>
                                    <TerminalIcon />
                                </Tooltip>
                            )}
                            {activity.event.startsWith('server:sftp.') && (
                                <Tooltip placement={'top'} content={'Using SFTP'}>
                                    <FolderOpenIcon />
                                </Tooltip>
                            )}
                            {children}
                        </div>
                    </div>
                    {resource && <div className={style.description}>{resource}</div>}
                    <div className={'mt-1 flex items-center text-sm'}>
                        {activity.ip && (
                            <span>
                                {activity.ip}
                                <span className={'text-gray-400'}>&nbsp;|&nbsp;</span>
                            </span>
                        )}
                        <Tooltip placement={'right'} content={format(activity.timestamp, 'MMM do, yyyy H:mm:ss')}>
                            <span>
                                {format(activity.timestamp, 'MMM d, yyyy HH:mm:ss')} &middot;{' '}
                                {formatDistanceToNowStrict(activity.timestamp, { addSuffix: true })}
                            </span>
                        </Tooltip>
                    </div>
                </div>
                {activity.hasAdditionalMetadata && <ActivityLogMetaButton meta={activity.properties} />}
            </div>
        </div>
    );
};
