import { cn } from '@/lib/utils';
import type { Member } from '@/types';

type AvatarProps = {
    member: Pick<Member, 'first_name' | 'last_name'> & {
        photo_url?: string | null;
    };
    size?: 'sm' | 'lg';
};

export function Avatar({ member, size = 'sm' }: AvatarProps) {
    const classes = size === 'lg' ? 'size-20 text-2xl' : 'size-9 text-xs';

    if (member.photo_url) {
        return (
            <img
                src={member.photo_url}
                alt=""
                className={cn(classes, 'shrink-0 rounded-full object-cover')}
            />
        );
    }

    return (
        <div
            className={cn(
                classes,
                'flex shrink-0 items-center justify-center rounded-full bg-brand-100 font-semibold text-brand-800 dark:bg-brand-900/50 dark:text-brand-200',
            )}
        >
            {member.first_name.charAt(0)}
            {member.last_name.charAt(0)}
        </div>
    );
}
