import { createRoute, useNavigate } from '@tanstack/react-router'
import { rootRoute } from '../__root'
import { useState } from 'react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useAuth } from '@/providers/auth-provider'

export const adminLoginRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/admin/login',
  component: AdminLogin,
})

function AdminLogin() {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)
  const { login } = useAuth()
  const navigate = useNavigate()

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError('')

    if (!email || !password) {
      setError('Ingresa tu correo y contraseña')
      return
    }

    setLoading(true)
    const success = await login(email, password)
    setLoading(false)

    if (success) {
      navigate({ to: '/admin/dashboard' })
    } else {
      setError('Credenciales incorrectas')
    }
  }

  return (
    <main className="min-h-screen flex items-center justify-center p-4 md:p-8 bg-surface">
      <div className="w-full max-w-[1280px] bg-white rounded-xl shadow-lg flex flex-col md:flex-row overflow-hidden min-h-[700px]">
        <div className="w-full md:w-1/2 p-8 md:p-12 lg:p-16 flex flex-col justify-between">
          <div className="flex-grow flex flex-col justify-center max-w-md mx-auto w-full">
            <div className="mb-10 text-center md:text-left">
              <h1 className="text-3xl md:text-4xl font-bold tracking-tight text-primary mb-3">
                Bienvenido de nuevo &#x1F44B;
              </h1>
              <p className="text-sm text-muted-foreground">
                Hoy es un nuevo día. Es tu día. Tu le das forma. Inicia sesión para empezar a gestionar tus proyectos.
              </p>
            </div>

            <form onSubmit={handleSubmit} className="space-y-6">
              {error && (
                <p className="text-sm text-destructive bg-destructive/10 p-3 rounded-lg">{error}</p>
              )}

              <div>
                <Label className="text-xs font-semibold tracking-wider uppercase text-muted-foreground mb-2 block" htmlFor="email">
                  Correo electrónico
                </Label>
                <Input
                  id="email"
                  type="email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="Ejemplo@email.com"
                  className="px-4 py-3 bg-surface-low border-border focus-visible:ring-primary focus-visible:border-primary text-sm"
                />
              </div>

              <div>
                <Label className="text-xs font-semibold tracking-wider uppercase text-muted-foreground mb-2 block" htmlFor="password">
                  Contraseña
                </Label>
                <Input
                  id="password"
                  type="password"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="Ingresa tu contraseña"
                  autoFocus
                  className="px-4 py-3 bg-surface-low border-border focus-visible:ring-primary focus-visible:border-primary text-sm"
                />
              </div>

              <Button
                type="submit"
                variant="default"
                disabled={loading}
                className="w-full text-lg font-semibold py-6 shadow-md"
              >
                {loading ? 'Iniciando sesión...' : 'Iniciar sesión'}
              </Button>
            </form>
          </div>

          <div className="mt-8 pt-6 text-center border-t border-surface-container">
            <p className="text-xs font-semibold tracking-wider text-muted-foreground/60 uppercase">
              &#x00A9; {new Date().getFullYear()} PAB&#x00D3;N TATTOO STUDIO. TODOS LOS DERECHOS RESERVADOS.
            </p>
          </div>
        </div>

        <div className="hidden md:block md:w-1/2 relative bg-primary">
          <img
            className="absolute inset-0 w-full h-full object-cover rounded-r-xl"
            src="/img/img-1.webp"
            alt="Pabón Tattoo Studio"
          />
          <div className="absolute inset-0 bg-primary/10 rounded-r-xl" />
        </div>
      </div>
    </main>
  )
}
