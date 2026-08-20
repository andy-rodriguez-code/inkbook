import { createRoute } from '@tanstack/react-router'
import { adminRoute } from './__root'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { useHorarios } from '@/features/hooks'
import { useEffect, useState } from 'react'
import { Save, Undo, Info, DoorOpen, DoorClosed } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { toast } from 'sonner'

const DIA_NOMBRES = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado']

export const adminHorariosRoute = createRoute({
  getParentRoute: () => adminRoute,
  path: '/horarios',
  component: AdminHorarios,
})

function AdminHorarios() {
  const { data: horarios, refetch } = useHorarios()
  const [activos, setActivos] = useState<Record<number, boolean>>({})
  const [aperturas, setAperturas] = useState<Record<number, string>>({})
  const [cierres, setCierres] = useState<Record<number, string>>({})

  useEffect(() => {
    if (horarios) {
      const a: Record<number, boolean> = {}
      const ap: Record<number, string> = {}
      const c: Record<number, string> = {}
      for (let i = 0; i < 7; i++) {
        const dia = horarios[i]
        a[i] = dia?.activo ?? (i !== 0)
        ap[i] = dia?.apertura ?? (i === 0 ? '10:00' : '09:00')
        c[i] = dia?.cierre ?? (i === 0 ? '17:00' : '18:00')
      }
      setActivos(a)
      setAperturas(ap)
      setCierres(c)
    }
  }, [horarios])

  const guardar = () => {
    const form = document.getElementById('horarios-form') as HTMLFormElement
    if (!form) return
    const hiddenFrame = document.getElementById('hidden-frame') as HTMLIFrameElement

    hiddenFrame.onload = () => {
      try {
        const doc = hiddenFrame.contentDocument || hiddenFrame.contentWindow?.document
        const body = doc?.body?.textContent || ''
        const resp = JSON.parse(body)
        if (resp.success) {
          toast.success('Horarios actualizados correctamente')
          refetch()
        }
      } catch {
        toast.error('Error al guardar horarios')
      }
      hiddenFrame.onload = null
    }

    form.submit()
  }

  const now = new Date()
  const diaHoy = now.getDay()
  const horaActual = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
  const hoyData = horarios?.[diaHoy]
  const estaAbierto = hoyData?.activo && horaActual >= hoyData.apertura && horaActual < hoyData.cierre

  return (
    <div>
      <div className="bg-blue-50 border-l-4 border-blue-500 p-6 rounded-lg mb-6">
        <div className="flex items-start gap-3">
          <Info className="w-6 h-6 text-blue-500 shrink-0 mt-0.5" />
          <div className="text-blue-800 text-sm space-y-1">
            <p>• Los horarios configurados afectan la disponibilidad de reservas</p>
            <p>• Los dias desactivados no permitiran reservas</p>
            <p>• Los cambios se aplican inmediatamente al guardar</p>
          </div>
        </div>
      </div>

      <Card>
        <div className="bg-primary p-6 text-white rounded-t-xl">
          <h3 className="text-lg font-bold flex items-center gap-2">Horarios Semanales</h3>
        </div>
        <CardContent className="p-6">
          <div className="space-y-4">
            {DIA_NOMBRES.map((nombre, i) => {
              const isActive = activos[i]
              if (isActive === undefined) return null
              return (
                <div key={nombre} className="border border-gray-200 rounded-xl p-6 hover:border-gray-400 transition">
                  <div className="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
                    <div className="flex items-center gap-4">
                      <input
                        type="checkbox"
                        checked={isActive}
                        onChange={(e) => setActivos(prev => ({ ...prev, [i]: e.target.checked }))}
                        className="w-5 h-5 accent-black rounded"
                      />
                      <span className="font-bold text-gray-800 text-lg">{nombre}</span>
                    </div>
                    <div>
                      <label className="block text-sm font-semibold text-gray-700 mb-2">Apertura</label>
                      <input
                        type="time"
                        value={aperturas[i] || '09:00'}
                        disabled={!isActive}
                        onChange={(e) => setAperturas(prev => ({ ...prev, [i]: e.target.value }))}
                        className="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:border-gray-900 disabled:bg-gray-100 disabled:text-gray-400"
                      />
                    </div>
                    <div>
                      <label className="block text-sm font-semibold text-gray-700 mb-2">Cierre</label>
                      <input
                        type="time"
                        value={cierres[i] || '18:00'}
                        disabled={!isActive}
                        onChange={(e) => setCierres(prev => ({ ...prev, [i]: e.target.value }))}
                        className="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:border-gray-900 disabled:bg-gray-100 disabled:text-gray-400"
                      />
                    </div>
                    <div className="text-center">
                      <Badge variant={isActive ? 'default' : 'destructive'} className="px-4 py-1">
                        {isActive ? 'Abierto' : 'Cerrado'}
                      </Badge>
                    </div>
                  </div>
                </div>
              )
            })}
          </div>
          <div className="mt-8 flex justify-end gap-4">
            <Button variant="outline" onClick={() => refetch()}><Undo className="w-4 h-4 mr-2" />Restablecer</Button>
            <Button className="bg-primary hover:bg-gray-800 text-white rounded-full" onClick={guardar}>
              <Save className="w-4 h-4 mr-2" />Guardar Cambios
            </Button>
          </div>
        </CardContent>
      </Card>

      <form id="horarios-form" action="/admin/horarios.php" method="POST" target="hidden-frame">
        <input type="hidden" name="accion" value="actualizar_horarios" />
        {DIA_NOMBRES.map((_, i) => {
          const id = i + 1
          return (
            <span key={i}>
              <input type="hidden" name={`activo[${id}]`} value={activos[i] ? '1' : '0'} />
              <input type="hidden" name={`apertura[${id}]`} value={aperturas[i] || '09:00'} />
              <input type="hidden" name={`cierre[${id}]`} value={cierres[i] || '18:00'} />
            </span>
          )
        })}
      </form>
      <iframe id="hidden-frame" name="hidden-frame" style={{ display: 'none' }} title="hidden" />

      <Card className="mt-8">
        <div className="p-6 border-b bg-gradient-to-r from-gray-50 to-white">
          <h3 className="text-lg font-bold text-gray-800 flex items-center gap-2">Vista Previa</h3>
          <p className="text-sm text-gray-500 mt-1">Asi veran los clientes tu horario</p>
        </div>
        <CardContent className="p-6">
          <div className={`mb-6 p-6 rounded-xl border-2 ${estaAbierto ? 'bg-green-100 border-green-500' : 'bg-red-100 border-red-500'}`}>
            <div className="flex items-center justify-between">
              <div>
                <h4 className={`text-lg font-bold ${estaAbierto ? 'text-green-800' : 'text-red-800'}`}>
                  Estado Actual: {estaAbierto ? 'ABIERTO' : 'CERRADO'}
                </h4>
                <p className={`text-sm mt-1 ${estaAbierto ? 'text-green-700' : 'text-red-700'}`}>
                  {DIA_NOMBRES[diaHoy]}, {now.toLocaleDateString('es-CO')} {horaActual}
                </p>
              </div>
              {estaAbierto ? <DoorOpen className="text-5xl text-green-600" /> : <DoorClosed className="text-5xl text-red-600" />}
            </div>
          </div>
          <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            {DIA_NOMBRES.map((nombre, i) => {
              const isActive = activos[i]
              if (isActive === undefined) return null
              const esHoy = i === diaHoy
              return (
                <div key={nombre} className={`p-4 rounded-xl border-2 ${isActive ? 'bg-green-50 border-green-200' : 'bg-gray-50 border-gray-200'} ${esHoy ? 'ring-2 ring-black' : ''}`}>
                  <div className="flex items-center justify-between mb-2">
                    <span className="font-bold text-gray-800 text-sm flex items-center gap-2">
                      {nombre}
                      {esHoy && <Badge className="bg-primary text-white text-xs">HOY</Badge>}
                    </span>
                  </div>
                  {isActive ? (
                    <p className="text-sm text-gray-700">{aperturas[i] || '09:00'} - {cierres[i] || '18:00'}</p>
                  ) : (
                    <p className="text-sm text-red-600 font-semibold">Cerrado</p>
                  )}
                </div>
              )
            })}
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
