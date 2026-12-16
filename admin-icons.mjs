import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import * as icons from 'lucide-react';

const names = [
    'Activity',
    'Boxes',
    'Check',
    'ChevronRight',
    'CircleAlert',
    'CircleArrowRight',
    'Clock',
    'CodeXml',
    'Database',
    'Download',
    'ExternalLink',
    'Eye',
    'EyeOff',
    'FolderTree',
    'Gamepad2',
    'GitBranch',
    'GitFork',
    'Globe',
    'Heart',
    'HeartPulse',
    'HeartCrack',
    'Cpu',
    'CirclePause',
    'CirclePlay',
    'ShieldCheck',
    'TriangleAlert',
    'Package',
    'Terminal',
    'KeyRound',
    'History',
    'ArrowDownToLine',
    'Pencil',
    'Trash',
    'LogIn',
    'CircleStop',
    'Timer',
    'HeartOff',
    'HardDrive',
    'MemoryStick',
    'LayoutDashboard',
    'LayoutGrid',
    'LifeBuoy',
    'Link',
    'Lock',
    'LockOpen',
    'LogOut',
    'Menu',
    'Monitor',
    'Moon',
    'Network',
    'Plus',
    'Power',
    'RefreshCw',
    'Search',
    'Server',
    'Settings',
    'SquareMinus',
    'Star',
    'Sun',
    'Trash2',
    'Upload',
    'User',
    'Users',
    'X',
];

// Blade and jQuery change status classes at runtime. Ship only the masks used by those views.
export default function adminIcons() {
    return {
        name: 'admin-icons',
        enforce: 'pre',
        transform(code, id) {
            if (!id.endsWith('/resources/styles/admin.css')) return;
            const masks = names.map((name) => {
                const svg = renderToStaticMarkup(createElement(icons[name], { strokeWidth: 1.8 }));
                const slug = name.replace(/([a-z])([A-Z])/g, '$1-$2').toLowerCase();
                return `.i-${slug}{mask-image:url("data:image/svg+xml,${encodeURIComponent(svg)}")}`;
            });
            return code + masks.join('\n');
        },
    };
}
