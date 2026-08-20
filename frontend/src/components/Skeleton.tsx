import { cn } from '@/lib/utils'

function SkeletonLine({ className }: { className?: string }) {
  return <div className={cn('h-4 bg-gray-200 rounded animate-pulse', className)} />
}

function SkeletonBlock({ className }: { className?: string }) {
  return <div className={cn('bg-gray-200 rounded-xl animate-pulse', className)} />
}

export function CardSkeleton() {
  return (
    <div className="bg-white rounded-xl shadow-md p-6 space-y-4">
      <div className="flex items-center justify-between">
        <SkeletonBlock className="w-12 h-12 rounded-lg" />
        <SkeletonLine className="w-20 h-6 rounded-full" />
      </div>
      <SkeletonLine className="w-24 h-8" />
      <SkeletonLine className="w-32" />
    </div>
  )
}

export function TableRowSkeleton({ cols = 5 }: { cols?: number }) {
  return (
    <tr>
      {Array.from({ length: cols }).map((_, i) => (
        <td key={i} className="px-6 py-4">
          <SkeletonLine className="w-full" />
        </td>
      ))}
    </tr>
  )
}

export function ServiceCardSkeleton() {
  return (
    <div className="bg-white rounded-2xl shadow-md overflow-hidden">
      <SkeletonBlock className="w-full h-48" />
      <div className="p-5 space-y-3">
        <SkeletonLine className="w-3/4 h-5" />
        <SkeletonLine className="w-full" />
        <SkeletonLine className="w-1/2" />
      </div>
    </div>
  )
}

export function TextSkeleton({ lines = 3 }: { lines?: number }) {
  return (
    <div className="space-y-2">
      {Array.from({ length: lines }).map((_, i) => (
        <SkeletonLine key={i} className={i === lines - 1 ? 'w-2/3' : 'w-full'} />
      ))}
    </div>
  )
}
