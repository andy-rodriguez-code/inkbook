export interface Servicio {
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

export interface HorarioOperacion {
  dia_semana: number
  hora_apertura: string
  hora_cierre: string
  activo: boolean
}

export interface Reserva {
  id: number
  servicio_id: number
  nombre_cliente: string
  correo: string
  telefono: string
  fecha: string
  hora_inicio: string
  hora_fin: string
  estado: 'pendiente' | 'confirmada' | 'cancelada'
  estado_pago: 'pendiente' | 'pagado' | 'fallido'
  mensaje: string | null
  servicio?: Servicio
}

export interface Review {
  id: number
  servicio_id: number | null
  nombre_cliente: string
  rating: number
  comentario: string
  fecha: string
}

export interface ApiResponse<T> {
  success: boolean
  message?: string
  data?: T
}

export interface HoraDisponible {
  hora: string
  hora_fin: string
  disponible: boolean
}
