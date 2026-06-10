export function formatDate(value) {
    if (!value) return '';
    return new Date(value).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

export function avatarFor(user) {
    if (user?.avatar) return user.avatar;
    const name = encodeURIComponent(user?.name || 'User');
    return `https://ui-avatars.com/api/?name=${name}&background=6366f1&color=fff`;
}

export function compactNumber(value) {
    return new Intl.NumberFormat('en', { notation: 'compact' }).format(value || 0);
}
