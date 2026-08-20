import { useState, useEffect } from 'react'
import { useBooking, getTotalPrice, getTotalDuration, formatDuration } from './BookingContext'
import { useNavigate } from '@tanstack/react-router'
import { ArrowLeft, Clock, Check } from 'lucide-react'
import { motion } from 'motion/react'
import { z } from 'zod'
import { toast } from 'sonner'

const customerSchema = z.object({
  nombre: z.string().min(3, 'El nombre debe tener al menos 3 caracteres'),
  email: z.string().email('Correo electrónico no válido'),
  telefono: z.string().regex(/^[\d\s+\-()]+$/, 'El teléfono no es válido'),
})

type FieldErrors = Partial<Record<'nombre' | 'email' | 'telefono', string>>

function SuccessModal({ onClose }: { onClose: () => void }) {
  return (
    <motion.div
      initial={{ opacity: 0 }}
      animate={{ opacity: 1 }}
      className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm"
    >
      <motion.div
        initial={{ scale: 0.8, opacity: 0 }}
        animate={{ scale: 1, opacity: 1 }}
        transition={{ type: 'spring', duration: 0.5 }}
        className="bg-white rounded-3xl p-10 text-center max-w-sm mx-4 shadow-2xl"
      >
        <motion.div
          initial={{ scale: 0 }}
          animate={{ scale: 1 }}
          transition={{ delay: 0.2, type: 'spring', stiffness: 200 }}
          className="w-20 h-20 bg-gradient-to-br from-green-400 to-emerald-500 rounded-full flex items-center justify-center mx-auto mb-6"
        >
          <motion.div
            initial={{ scale: 0 }}
            animate={{ scale: 1 }}
            transition={{ delay: 0.4, type: 'spring', stiffness: 200 }}
          >
            <Check className="w-10 h-10 text-white" strokeWidth={3} />
          </motion.div>
        </motion.div>
        <motion.h2
          initial={{ y: 10, opacity: 0 }}
          animate={{ y: 0, opacity: 1 }}
          transition={{ delay: 0.5 }}
          className="text-2xl font-bold text-gray-900 mb-2"
        >
          ¡Confirmado!
        </motion.h2>
        <motion.p
          initial={{ y: 10, opacity: 0 }}
          animate={{ y: 0, opacity: 1 }}
          transition={{ delay: 0.6 }}
          className="text-gray-500 mb-8"
        >
          Tu cita ha sido registrada exitosamente.
        </motion.p>
        <motion.button
          initial={{ y: 10, opacity: 0 }}
          animate={{ y: 0, opacity: 1 }}
          transition={{ delay: 0.7 }}
          onClick={onClose}
          className="bg-primary text-white rounded-full px-10 py-3 font-medium hover:bg-gray-800 transition-colors"
        >
          Volver al inicio
        </motion.button>
      </motion.div>
    </motion.div>
  )
}

export function BookingConfirmation() {
  const { state, dispatch } = useBooking()
  const navigate = useNavigate()
  const [nombre, setNombre] = useState(state.nombre)
  const [email, setEmail] = useState(state.email)
  const [telefono, setTelefono] = useState(state.telefono)
  const [notas, setNotas] = useState(state.notas)
  const [fieldErrors, setFieldErrors] = useState<FieldErrors>({})
  const [submitting, setSubmitting] = useState(false)
  const [confirmed, setConfirmed] = useState(false)
  const [csrfToken, setCsrfToken] = useState('')

  const total = getTotalPrice(state.selectedServices)
  const duration = getTotalDuration(state.selectedServices)

  useEffect(() => {
    fetch('/api/csrf-token.php')
      .then((res) => res.json())
      .then((data) => setCsrfToken(data.csrf_token))
      .catch(() => {})
  }, [])

  if (confirmed) {
    return <SuccessModal onClose={() => { dispatch({ type: 'RESET' }); navigate({ to: '/' }) }} />
  }

  const validateAndSubmit = () => {
    const result = customerSchema.safeParse({ nombre, email, telefono })
    if (!result.success) {
      const errors: FieldErrors = {}
      for (const issue of result.error.issues) {
        const field = issue.path[0] as keyof FieldErrors
        if (!errors[field]) errors[field] = issue.message
      }
      setFieldErrors(errors)
      return
    }
    setFieldErrors({})
    dispatch({ type: 'SET_CUSTOMER', nombre, email, telefono, notas })

    if (state.selectedServices.length === 0) {
      toast.error('Selecciona al menos un servicio')
      return
    }

    setSubmitting(true)

    const formData = new FormData()
    formData.append('servicio_id', String(state.selectedServices[0]!.id))
    formData.append('nombre', nombre)
    formData.append('email', email)
    formData.append('telefono', telefono)
    formData.append('fecha', state.date)
    formData.append('hora_inicio', state.time)
    formData.append('notas', notas)
    formData.append('csrf_token', csrfToken)

    fetch('/confirmar_reserva.php', { method: 'POST', credentials: 'include', body: formData })
      .then((res) => {
        if (res.redirected) {
          setConfirmed(true)
        } else {
          toast.error('Error al confirmar la reserva. Intenta nuevamente.')
        }
      })
      .catch(() => {
        toast.error('Error de conexión. Verifica tu internet.')
      })
      .finally(() => setSubmitting(false))
  }

  return (
    <div className="flex items-start justify-center min-h-[60vh] pt-4">
      <div className="w-full max-w-lg bg-white rounded-3xl shadow-sm border border-gray-100 p-6 md:p-8">
        <h2 className="text-2xl font-bold tracking-tight mb-1">Tus datos</h2>
        <p className="text-gray-500 mb-6">Completá tus datos para confirmar la reserva</p>

        <div className="bg-gray-50 rounded-2xl p-4 mb-6 space-y-3">
          <h3 className="font-bold text-base mb-2">Resumen de tu reserva</h3>
          {state.selectedServices.map((s) => (
            <div key={s.id} className="flex justify-between items-start text-sm">
              <div>
                <p className="font-semibold">{s.nombre}</p>
                <p className="text-gray-400"><Clock className="w-3 h-3 inline mr-1" />{formatDuration(s.duracion_minutos)}</p>
              </div>
              <span className="font-bold">${Number(s.precio).toLocaleString('es-CO')}</span>
            </div>
          ))}
          <div className="border-t border-gray-200 pt-3 flex justify-between text-sm">
            <div>
              <p className="font-medium">{state.date && new Date(state.date + 'T00:00:00').toLocaleDateString('es-CO')}</p>
              <p className="text-gray-400">{state.time}</p>
            </div>
            <span className="font-bold text-lg">${total.toLocaleString('es-CO')}</span>
          </div>
        </div>

        <div className="space-y-4">
          <div>
            <label htmlFor="cNombre" className="block text-sm font-medium text-gray-700 mb-1.5">Nombre completo *</label>
            <input
              id="cNombre"
              value={nombre}
              onChange={(e) => { setNombre(e.target.value); setFieldErrors((p) => ({ ...p, nombre: undefined })) }}
              placeholder="Juan Perez"
              className={`w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-base outline-none transition-colors placeholder:text-gray-400 focus:border-primary focus:ring-2 focus:ring-primary/10 ${fieldErrors.nombre ? 'border-red-400 focus:border-red-400 focus:ring-red-400/10' : ''}`}
            />
            {fieldErrors.nombre && <p className="text-red-500 text-sm mt-1">{fieldErrors.nombre}</p>}
          </div>
          <div>
            <label htmlFor="cEmail" className="block text-sm font-medium text-gray-700 mb-1.5">Correo electrónico *</label>
            <input
              id="cEmail"
              type="email"
              value={email}
              onChange={(e) => { setEmail(e.target.value); setFieldErrors((p) => ({ ...p, email: undefined })) }}
              placeholder="juan@ejemplo.com"
              className={`w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-base outline-none transition-colors placeholder:text-gray-400 focus:border-primary focus:ring-2 focus:ring-primary/10 ${fieldErrors.email ? 'border-red-400 focus:border-red-400 focus:ring-red-400/10' : ''}`}
            />
            {fieldErrors.email && <p className="text-red-500 text-sm mt-1">{fieldErrors.email}</p>}
          </div>
          <div>
            <label htmlFor="cTelefono" className="block text-sm font-medium text-gray-700 mb-1.5">Teléfono *</label>
            <input
              id="cTelefono"
              type="tel"
              value={telefono}
              onChange={(e) => { setTelefono(e.target.value); setFieldErrors((p) => ({ ...p, telefono: undefined })) }}
              placeholder="+57 300 123 4567"
              className={`w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-base outline-none transition-colors placeholder:text-gray-400 focus:border-primary focus:ring-2 focus:ring-primary/10 ${fieldErrors.telefono ? 'border-red-400 focus:border-red-400 focus:ring-red-400/10' : ''}`}
            />
            {fieldErrors.telefono && <p className="text-red-500 text-sm mt-1">{fieldErrors.telefono}</p>}
          </div>
          <div>
            <label htmlFor="cNotas" className="block text-sm font-medium text-gray-700 mb-1.5">Notas (opcional)</label>
            <input
              id="cNotas"
              value={notas}
              onChange={(e) => setNotas(e.target.value)}
              placeholder="Alergias, preferencias..."
              className="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-base outline-none transition-colors placeholder:text-gray-400 focus:border-primary focus:ring-2 focus:ring-primary/10"
            />
          </div>
        </div>

        <div className="flex gap-4 mt-6">
          <button
            onClick={() => navigate({ to: '/reservar/fecha-y-hora' })}
            className="flex-1 flex items-center justify-center gap-2 py-3 rounded-full border border-gray-200 text-gray-700 font-medium hover:bg-gray-50 transition-colors"
          >
            <ArrowLeft className="w-4 h-4" /> Atrás
          </button>
          <button
            className="flex-1 bg-primary hover:bg-gray-800 text-white rounded-full py-3.5 font-medium transition-colors disabled:opacity-50"
            disabled={submitting}
            onClick={validateAndSubmit}
          >
            {submitting ? 'Confirmando...' : 'Confirmar reserva'}
          </button>
        </div>
      </div>
    </div>
  )
}
