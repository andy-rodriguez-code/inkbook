import { Star, ChevronLeft, ChevronRight } from 'lucide-react'
import { useReviews } from '@/features/hooks'
import { useRef } from 'react'
import { Button } from '@/components/ui/button'

export function ReviewCarousel() {
  const { data: reviews, isLoading } = useReviews()
  const scrollRef = useRef<HTMLDivElement>(null)

  const scroll = (dir: number) => {
    if (scrollRef.current) scrollRef.current.scrollBy({ left: dir * 320, behavior: 'smooth' })
  }

  if (isLoading) {
    return (
      <section className="mt-12">
        <h2 className="text-2xl font-bold mb-6">Reseñas de nuestros clientes</h2>
        <div className="flex gap-4 overflow-hidden">
          {[1,2,3].map(i => <div key={i} className="min-w-[280px] w-[300px] h-32 bg-gray-100 rounded-2xl animate-pulse" />)}
        </div>
      </section>
    )
  }

  if (!reviews || reviews.length === 0) {
    return (
      <section className="mt-12">
        <h2 className="text-2xl font-bold mb-6">Reseñas de nuestros clientes</h2>
        <p className="text-gray-400 text-center py-8">Aún no hay reseñas. ¡Sé el primero!</p>
      </section>
    )
  }

  return (
    <section className="mt-12">
      <div className="flex items-center justify-between mb-6">
        <h2 className="text-2xl font-bold">Reseñas de nuestros clientes</h2>
        <div className="flex gap-2">
          <Button variant="outline" size="icon" className="rounded-full" onClick={() => scroll(-1)}>
            <ChevronLeft className="w-5 h-5" />
          </Button>
          <Button variant="outline" size="icon" className="rounded-full" onClick={() => scroll(1)}>
            <ChevronRight className="w-5 h-5" />
          </Button>
        </div>
      </div>
      <div ref={scrollRef} className="flex overflow-x-auto gap-4 pb-4 scrollbar-hide snap-x">
        {reviews.map((r: any) => (
          <div key={r.id} className="min-w-[280px] w-[300px] bg-white p-5 rounded-2xl shadow-sm border border-gray-100 snap-start shrink-0">
            <div className="flex gap-3 items-center mb-3">
              <div className="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center text-sm font-bold text-gray-500">
                {r.nombre_cliente?.charAt(0) || '?'}
              </div>
              <div>
                <div className="flex text-accent mb-0.5">
                  {Array.from({ length: r.rating || 5 }).map((_, i) => <Star key={i} className="w-3.5 h-3.5 fill-current" />)}
                </div>
                <p className="font-semibold text-sm">{r.nombre_cliente}</p>
              </div>
            </div>
            <p className="text-sm text-gray-600 line-clamp-3">{r.comentario}</p>
          </div>
        ))}
      </div>
    </section>
  )
}
