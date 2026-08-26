import { createContext, useContext, useState, useEffect, type ReactNode } from 'react'

interface AuthState {
  isAuthenticated: boolean
  login: (email: string, password: string) => Promise<boolean>
  logout: () => void
}

const AuthContext = createContext<AuthState>({
  isAuthenticated: false,
  login: async () => false,
  logout: () => {},
})

export function AuthProvider({ children }: { children: ReactNode }) {
  const [isAuthenticated, setIsAuthenticated] = useState(false)

  useEffect(() => {
    fetch('/admin/api/obtener_reservas.php', { credentials: 'include' })
      .then((res) => { if (res.ok) setIsAuthenticated(true) })
      .catch(() => {})
  }, [])

  const login = async (email: string, password: string): Promise<boolean> => {
    const formData = new URLSearchParams()
    formData.append('email', email)
    formData.append('password', password)
    const res = await fetch('/admin/login.php', {
      method: 'POST',
      credentials: 'include',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'fetch',
      },
      body: formData.toString(),
    })
    if (res.redirected) {
      setIsAuthenticated(true)
      return true
    }
    return false
  }

  const logout = () => {
    fetch('/admin/logout.php', { credentials: 'include' }).finally(() => setIsAuthenticated(false))
  }

  return (
    <AuthContext.Provider value={{ isAuthenticated, login, logout }}>
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth() {
  return useContext(AuthContext)
}
