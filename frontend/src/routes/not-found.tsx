import { createRoute } from '@tanstack/react-router'
import { rootRoute } from './__root'
import { FileQuestion, ArrowLeft } from 'lucide-react'

export const notFoundRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '*',
  component: NotFound,
})

export function NotFound() {
  return (
    <main className="min-h-screen flex items-center justify-center bg-surface p-4">
      <div className="text-center max-w-md">
        <FileQuestion className="w-20 h-20 text-gray-300 mx-auto mb-4" />
        <h1 className="text-3xl font-bold text-primary mb-2">Página no encontrada</h1>
        <p className="text-gray-500 mb-8">
          La página que buscas no existe o fue movida.
        </p>
        <a
          href="/"
          className="inline-flex items-center gap-2 text-primary font-semibold hover:underline"
        >
          <ArrowLeft className="w-4 h-4" />
          Volver al inicio
        </a>
      </div>
    </main>
  )
}
