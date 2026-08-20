import { createRoute } from '@tanstack/react-router'
import { rootRoute } from './__root'
import { Card, CardContent } from '@/components/ui/card'
import { Check } from 'lucide-react'
import { Button } from '@/components/ui/button'

export const confirmarRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/confirmar/$id',
  component: ConfirmarPage,
})

function ConfirmarPage() {
  const { id } = confirmarRoute.useParams()

  return (
    <main className="max-w-2xl mx-auto px-4 py-12">
      <Card>
        <CardContent className="p-8 text-center">
          <div className="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
            <Check className="w-10 h-10 text-green-600" />
          </div>
          <h1 className="text-3xl font-bold text-gray-800 mb-2">Reserva Confirmada!</h1>
          <p className="text-gray-600 text-lg mb-6">Tu cita ha sido registrada exitosamente.</p>

          <div className="bg-gray-50 rounded-xl p-6 mb-6 text-left space-y-3">
            <p><strong>Código de Reserva:</strong> #{id}</p>
            <p><strong>Estado:</strong> <span className="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm">Pendiente de Pago</span></p>
          </div>

          <div className="flex gap-4">
            <Button variant="outline" className="flex-1" onClick={() => window.print()}>Imprimir</Button>
            <Button className="flex-1" onClick={() => window.location.href = '/'}>Volver al Inicio</Button>
          </div>
        </CardContent>
      </Card>
    </main>
  )
}
