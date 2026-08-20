import { Instagram, Facebook, MessageCircle } from 'lucide-react'

export function Footer() {
  return (
    <footer className="bg-primary text-white py-8 mt-12 px-4">
      <div className="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center gap-6">
        <div className="flex items-center gap-3">
          <img src="/img/Favicon-Page.png" alt="Pabón" className="w-10 h-10 rounded-lg object-cover" />
          <div>
            <h3 className="font-bold text-xl uppercase tracking-wider">Pabón</h3>
            <p className="text-xs text-gray-400 uppercase tracking-widest">Tattoo Studio</p>
          </div>
        </div>
        <div className="flex flex-col items-center">
          <span className="text-sm text-gray-400 mb-2">Síguenos</span>
          <div className="flex gap-4">
            <a className="hover:text-accent transition-colors" href="https://www.instagram.com/pabontattoocompany" target="_blank" rel="noopener noreferrer"><Instagram className="w-5 h-5" /></a>
            <a className="hover:text-accent transition-colors" href="https://www.facebook.com/GeisonPabonDj" target="_blank" rel="noopener noreferrer"><Facebook className="w-5 h-5" /></a>
            <a className="hover:text-accent transition-colors" href="#"><MessageCircle className="w-5 h-5" /></a>
          </div>
        </div>
        <div className="text-xs text-gray-500 text-center md:text-right">
          <p>© {new Date().getFullYear()} Pabón Tattoo Studio</p>
          <p>Todos los derechos reservados.</p>
        </div>
      </div>
    </footer>
  )
}
