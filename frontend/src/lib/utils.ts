import { clsx } from 'clsx'
import { twMerge } from 'tailwind-merge'

export function cn(...inputs: Parameters<typeof clsx>) {
  return twMerge(clsx(inputs))
}

export function formatDuration(minutos: number): string {
  const m = Number(minutos)
  if (m < 60) return `${m} minutos`
  const horas = Math.floor(m / 60)
  const mins = m % 60
  if (mins === 0) return horas === 1 ? '1 hora' : `${horas} horas`
  const hText = horas === 1 ? '1 hora' : `${horas} horas`
  return `${hText} y ${mins} minutos`
}

export function formatPrice(precio: number | string): string {
  return `$${Number(precio).toLocaleString('es-CO')}`
}
