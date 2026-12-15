const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'Asia/Jakarta',
});

export function formatDateOnly(value: string): string {
    const date = value.slice(0, 10);
    return dateFormatter.format(new Date(`${date}T00:00:00Z`));
}

export function formatDateTime(value?: string | null): string {
    if (!value) return 'Belum tercatat';

    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Belum tercatat' : dateTimeFormatter.format(date);
}

export function formatSchedule(dateValue: string, startTime: string, endTime: string): string {
    const date = dateValue.slice(0, 10);
    const [year, month, day] = date.split('-').map(Number);
    const [startHour, startMinute] = startTime.slice(0, 5).split(':').map(Number);
    const [endHour, endMinute] = endTime.slice(0, 5).split(':').map(Number);
    const startDate = new Date(Date.UTC(year, month - 1, day));
    const endDate = new Date(startDate);

    if (endHour * 60 + endMinute <= startHour * 60 + startMinute) {
        endDate.setUTCDate(endDate.getUTCDate() + 1);
    }

    return `${dateFormatter.format(startDate)} ${startTime.slice(0, 5)} — ${dateFormatter.format(endDate)} ${endTime.slice(0, 5)}`;
}
