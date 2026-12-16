import React from 'react';
import { LucideIcon, LucideProps } from 'lucide-react';
type Props = LucideProps & { icon: LucideIcon };
export default function Icon({ icon: Glyph, size = 17, ...props }: Props) {
    return <Glyph aria-hidden='true' size={size} {...props} />;
}
