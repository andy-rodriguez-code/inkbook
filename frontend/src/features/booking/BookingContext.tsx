import { createContext, useContext, useReducer, type ReactNode, type Dispatch } from 'react'

interface Servicio {
  id: number
  nombre: string
  descripcion: string
  precio: number
  duracion_minutos: number
  categoria: string
  link_pago: string
  imagen: string | null
  activo: boolean
}

export interface BookingState {
  selectedServices: Servicio[]
  date: string
  time: string
  nombre: string
  email: string
  telefono: string
  notas: string
}

type BookingAction =
  | { type: 'TOGGLE_SERVICE'; service: Servicio }
  | { type: 'SET_DATE'; date: string }
  | { type: 'SET_TIME'; time: string }
  | { type: 'SET_CUSTOMER'; nombre: string; email: string; telefono: string; notas: string }
  | { type: 'RESET' }

const initialState: BookingState = {
  selectedServices: [],
  date: '',
  time: '',
  nombre: '',
  email: '',
  telefono: '',
  notas: '',
}

function bookingReducer(state: BookingState, action: BookingAction): BookingState {
  switch (action.type) {
    case 'TOGGLE_SERVICE': {
      const exists = state.selectedServices.find((s) => s.id === action.service.id)
      return {
        ...state,
        selectedServices: exists
          ? state.selectedServices.filter((s) => s.id !== action.service.id)
          : [...state.selectedServices, action.service],
      }
    }
    case 'SET_DATE':
      return { ...state, date: action.date, time: '' }
    case 'SET_TIME':
      return { ...state, time: action.time }
    case 'SET_CUSTOMER':
      return {
        ...state,
        nombre: action.nombre,
        email: action.email,
        telefono: action.telefono,
        notas: action.notas,
      }
    case 'RESET':
      return initialState
    default:
      return state
  }
}

const BookingContext = createContext<{
  state: BookingState
  dispatch: Dispatch<BookingAction>
}>({ state: initialState, dispatch: () => {} })

export function BookingProvider({ children }: { children: ReactNode }) {
  const [state, dispatch] = useReducer(bookingReducer, initialState)

  return (
    <BookingContext.Provider value={{ state, dispatch }}>
      {children}
    </BookingContext.Provider>
  )
}

export function useBooking() {
  return useContext(BookingContext)
}

export function getTotalPrice(services: Servicio[]): number {
  return services.reduce((sum, s) => sum + Number(s.precio), 0)
}

export function getTotalDuration(services: Servicio[]): number {
  return services.reduce((sum, s) => sum + Number(s.duracion_minutos), 0)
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
