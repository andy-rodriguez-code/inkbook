const API_BASE = ''

async function fetchApi<T>(url: string, options?: RequestInit): Promise<T> {
  const res = await fetch(`${API_BASE}${url}`, {
    credentials: 'include',
    headers: {
      'Content-Type': 'application/json',
      ...options?.headers,
    },
    ...options,
  })

  if (res.status === 401) {
    window.location.href = '/admin/login'
    throw new Error('No autorizado')
  }

  return res.json()
}

export function getServicios() {
  return fetchApi<{ id: number; nombre: string; descripcion: string; precio: number; duracion_minutos: number; categoria: string; link_pago: string; imagen: string | null; activo: boolean }[]>('/api/servicios.php')
}

export function getHorasDisponibles(fecha: string, servicioId: number) {
  return fetchApi<{ success: boolean; horarios: { hora: string; hora_fin: string; disponible: boolean }[]; cerrado?: boolean; apertura?: string; cierre?: string }>(`/api/horas_disponibles.php?fecha=${fecha}&servicio_id=${servicioId}`)
}

export function getHorarios() {
  return fetchApi<Record<string, { apertura: string; cierre: string; activo: boolean } | null>>('/api/horarios.php')
}

export function createReservation(data: Record<string, unknown>) {
  const formData = new FormData()
  for (const [key, value] of Object.entries(data)) {
    formData.append(key, String(value ?? ''))
  }
  return fetch('/confirmar_reserva.php', {
    method: 'POST',
    credentials: 'include',
    body: formData,
  })
}

export function loginAdmin(password: string) {
  return fetch('/admin/login.php', {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `password=${encodeURIComponent(password)}`,
  })
}
