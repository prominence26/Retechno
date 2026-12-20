import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...values: ClassValue[]) { return twMerge(clsx(values)); }

const rupiah = new Intl.NumberFormat('id-ID', {style:'currency', currency:'IDR', maximumFractionDigits:0});
export const money = (value: string | number) => rupiah.format(Number(value));
const displayLabels: Record<string, string> = {demo: 'Sample', simulated: 'Test payment', simulator: 'Test payment'};
export const label = (value: string) => displayLabels[value] ?? value.replaceAll('_',' ').replace(/^./, (letter) => letter.toUpperCase());
export const hrefFor = (category: string) => '/buy?category=' + encodeURIComponent(category);
export const time = (input: string) => new Intl.DateTimeFormat('id-ID', {dateStyle:'medium',timeStyle:'short', timeZone:'Asia/Jakarta'}).format(new Date(input));
