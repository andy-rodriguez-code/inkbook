import { createRoute } from '@tanstack/react-router'
import { adminRoute } from './__root'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription, DialogFooter } from '@/components/ui/dialog'
import { useServicios } from '@/features/hooks'
import { useRef, useState } from 'react'
import { Plus, Pencil, Trash2, Pause, Play, Paintbrush, Upload } from 'lucide-react'
import { toast } from 'sonner'
import { useQueryClient } from '@tanstack/react-query'
import type { Servicio } from '@/types'
import { formatDuration, formatPrice } from '@/lib/utils'

export const adminServiciosRoute = createRoute({
  getParentRoute: () => adminRoute,
  path: '/servicios',
  component: AdminServicios,
})

function AdminServicios() {
  const { data: servicios, isLoading } = useServicios()
  const queryClient = useQueryClient()
  const [modalOpen, setModalOpen] = useState(false)
  const [deleteOpen, setDeleteOpen] = useState(false)
  const [editing, setEditing] = useState<Servicio | null>(null)
  const [deleting, setDeleting] = useState<Servicio | null>(null)
  const [preview, setPreview] = useState<string | null>(null)
  const [selectedFile, setSelectedFile] = useState<File | null>(null)
  const [saving, setSaving] = useState(false)
  const formRef = useRef<HTMLFormElement>(null)

  const openCreate = () => { setEditing(null); setModalOpen(true); setPreview(null); setSelectedFile(null) }
  const openEdit = (s: Servicio) => { setEditing(s); setModalOpen(true); setPreview(s.imagen ? `/img/${s.imagen}` : null); setSelectedFile(null) }
  const openDelete = (s: Servicio) => { setDeleting(s); setDeleteOpen(true) }

  const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0]
    if (file) {
      setSelectedFile(file)
      setPreview(URL.createObjectURL(file))
    }
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setSaving(true)
    const form = formRef.current
    if (!form) return

    const fd = new FormData(form)
    fd.set('accion', editing ? 'editar' : 'crear')
    if (editing) fd.set('servicio_id', String(editing.id))
    if (selectedFile) fd.set('imagen', selectedFile)

    try {
      const res = await fetch('/admin/servicios.php', { method: 'POST', credentials: 'include', body: fd })
      if (res.ok) {
        toast.success(editing ? 'Servicio actualizado' : 'Servicio creado')
        queryClient.invalidateQueries({ queryKey: ['servicios'] })
        setModalOpen(false)
      } else {
        toast.error('Error al guardar')
      }
    } catch {
      toast.error('Error de conexion')
    }
    setSaving(false)
  }

  const toggleServicio = async (s: Servicio) => {
    const fd = new FormData()
    fd.append('accion', 'toggle_estado')
    fd.append('servicio_id', String(s.id))
    const res = await fetch('/admin/servicios.php', { method: 'POST', credentials: 'include', body: fd })
    if (res.ok) {
      toast.success(s.activo ? 'Servicio desactivado' : 'Servicio activado')
      queryClient.invalidateQueries({ queryKey: ['servicios'] })
    }
  }

  const desactivarServicio = async () => {
    if (!deleting) return
    const fd = new FormData()
    fd.append('accion', 'eliminar')
    fd.append('servicio_id', String(deleting.id))
    const res = await fetch('/admin/servicios.php', { method: 'POST', credentials: 'include', body: fd })
    if (res.ok) {
      toast.success('Servicio desactivado')
      queryClient.invalidateQueries({ queryKey: ['servicios'] })
    }
    setDeleteOpen(false)
  }

  return (
    <div>
      <div className="flex justify-between items-center mb-6">
        <h3 className="text-xl font-bold text-primary">Gestión de Servicios</h3>
        <Button onClick={openCreate} className="bg-primary hover:bg-gray-800 text-white rounded-full">
          <Plus className="w-4 h-4 mr-2" /> Nuevo Servicio
        </Button>
      </div>

      {isLoading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          {[1, 2, 3, 4].map((i) => <div key={i} className="h-72 bg-gray-100 rounded-2xl animate-pulse" />)}
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          {(servicios ?? []).map((s) => (
            <Card key={s.id} className="overflow-hidden hover:shadow-md transition-shadow">
              <div className="h-40 bg-gray-100 overflow-hidden">
                {s.imagen
                  ? <img src={`/img/${s.imagen}`} alt={s.nombre} className="w-full h-full object-cover" loading="lazy" />
                  : <div className="w-full h-full bg-gradient-to-br from-gray-700 to-gray-900 flex items-center justify-center">
                      <div className="text-center text-white"><Paintbrush className="w-8 h-8 mx-auto mb-1" /><p className="text-xs">Sin imagen</p></div>
                    </div>
                }
              </div>
              <CardContent>
                <div className="flex items-center justify-between mb-1">
                  <h4 className="font-semibold text-sm text-primary">{s.nombre}</h4>
                  <Badge variant={s.activo ? 'default' : 'secondary'} className="text-xs">{s.activo ? 'Activo' : 'Inactivo'}</Badge>
                </div>
                <p className="text-xs text-gray-500 line-clamp-2 mb-3">{s.descripcion}</p>
                <div className="space-y-1 mb-3 text-sm text-gray-600">
                  <div className="flex justify-between"><span className="text-gray-400">Duración</span><span>{formatDuration(s.duracion_minutos)}</span></div>
                  <div className="flex justify-between"><span className="text-gray-400">Precio</span><span className="font-bold text-primary">{formatPrice(s.precio)}</span></div>
                </div>
                <div className="flex gap-1">
                  <Button variant="outline" size="sm" className="flex-1" onClick={() => openEdit(s)}><Pencil className="w-3 h-3 mr-1" />Editar</Button>
                  <Button variant="outline" size="sm" onClick={() => toggleServicio(s)}>{s.activo ? <Pause className="w-3 h-3" /> : <Play className="w-3 h-3" />}</Button>
                  <Button variant="outline" size="sm" className="text-red-500" onClick={() => openDelete(s)}><Trash2 className="w-3 h-3" /></Button>
                </div>
              </CardContent>
            </Card>
          ))}
        </div>
      )}

      <Dialog open={modalOpen} onOpenChange={setModalOpen}>
        <DialogContent className="max-w-lg">
          <DialogHeader>
            <DialogTitle>{editing ? 'Editar Servicio' : 'Nuevo Servicio'}</DialogTitle>
            <DialogDescription>{editing ? 'Modifica los datos del servicio.' : 'Agrega un nuevo servicio al catálogo.'}</DialogDescription>
          </DialogHeader>
          <form ref={formRef} onSubmit={handleSubmit} className="space-y-4">
            <div className="border-2 border-dashed border-gray-200 rounded-xl p-6 text-center cursor-pointer" onClick={() => document.getElementById('file-upload')?.click()}>
              {preview ? (
                <img src={preview} alt="Preview" className="mx-auto max-h-32 rounded-lg mb-3" />
              ) : (
                <Upload className="w-10 h-10 text-gray-300 mx-auto mb-2" />
              )}
              <p className="text-sm text-gray-500 mb-2">{selectedFile ? selectedFile.name : 'Haz clic para subir una imagen'}</p>
              <input id="file-upload" type="file" accept=".png,.jpg,.jpeg,.webp" className="hidden" onChange={handleFileChange} />
              <p className="text-xs text-gray-400">PNG, JPG, WEBP (máx. 5MB)</p>
            </div>
            <div>
              <Label htmlFor="sn">Nombre *</Label>
              <Input id="sn" name="nombre" defaultValue={editing?.nombre ?? ''} placeholder="Ej: Tatuaje Pequeño" required />
            </div>
            <div>
              <Label htmlFor="sd">Descripción</Label>
              <Input id="sd" name="descripcion" defaultValue={editing?.descripcion ?? ''} placeholder="Describe el servicio..." />
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div>
                <Label htmlFor="sdu">Duración (min) *</Label>
                <Input id="sdu" name="duracion" type="number" defaultValue={editing?.duracion_minutos ?? ''} placeholder="60" required />
              </div>
              <div>
                <Label htmlFor="sp">Precio (COP) *</Label>
                <Input id="sp" name="precio" type="number" defaultValue={editing?.precio ?? ''} placeholder="150000" required />
              </div>
            </div>
            <div>
              <Label htmlFor="sl">Link de Pago</Label>
              <Input id="sl" name="link_pago" defaultValue={editing?.link_pago ?? ''} placeholder="https://..." />
            </div>
            <DialogFooter>
              <Button variant="outline" type="button" onClick={() => setModalOpen(false)}>Cancelar</Button>
              <Button type="submit" className="bg-primary hover:bg-gray-800 text-white rounded-full" disabled={saving}>
                {saving ? 'Guardando...' : 'Guardar Servicio'}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>

      <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
        <DialogContent className="max-w-md">
          <DialogHeader>
            <DialogTitle className="text-red-600 flex items-center gap-2"><Trash2 className="w-5 h-5" />Desactivar Servicio</DialogTitle>
            <DialogDescription>¿Desactivar "{deleting?.nombre}"? No se mostrará en el sitio público.</DialogDescription>
          </DialogHeader>
          <DialogFooter>
            <Button variant="outline" onClick={() => setDeleteOpen(false)}>Cancelar</Button>
            <Button variant="destructive" onClick={desactivarServicio}>Sí, Desactivar</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  )
}
