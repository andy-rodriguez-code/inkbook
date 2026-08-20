import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import { getServicios, getHorasDisponibles, getHorarios, createReservation, loginAdmin } from '@/services/api'
import { toast } from 'sonner'

export function useServicios() {
  return useQuery({ queryKey: ['servicios'], queryFn: getServicios })
}

export function useHorasDisponibles(fecha: string | null, servicioId: number) {
  return useQuery({
    queryKey: ['horas', fecha, servicioId],
    queryFn: () => getHorasDisponibles(fecha!, servicioId),
    enabled: !!fecha && servicioId > 0,
  })
}

export function useHorarios() {
  return useQuery({ queryKey: ['horarios'], queryFn: getHorarios })
}

export function useReviews() {
  return useQuery({
    queryKey: ['reviews'],
    queryFn: () => fetch('/api/resenas.php').then(r => r.json()),
  })
}

export function useReservas(filtros?: Record<string, string>) {
  const params = new URLSearchParams(filtros).toString()
  return useQuery({
    queryKey: ['reservas', filtros],
    queryFn: () => fetch(`/admin/api/obtener_reservas.php?${params}`, { credentials: 'include' }).then(r => r.json()),
  })
}

export function useDashboard() {
  return useQuery({
    queryKey: ['dashboard'],
    queryFn: () => fetch('/admin/api/dashboard_stats.php', { credentials: 'include' }).then(r => {
      if (!r.ok) throw new Error('Error al cargar estadisticas')
      return r.json()
    }),
    staleTime: 60_000,
    retry: 1,
  })
}

export function useCreateReservation() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (data: Record<string, unknown>) => createReservation(data),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['servicios'] }),
    onError: () => toast.error('Error al crear la reserva. Intenta nuevamente.'),
  })
}

export function useLogin() {
  return useMutation({
    mutationFn: (password: string) => loginAdmin(password),
    onError: () => toast.error('Error al iniciar sesión. Verifica tu conexión.'),
  })
}
