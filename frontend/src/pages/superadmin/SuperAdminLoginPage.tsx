import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Mail, Lock, Loader2, ArrowLeft, Eye, EyeOff, Server } from 'lucide-react';
import logoLunara from '../../assets/logo-lunara.png';
import { api } from '../../services/api';

export default function SuperAdminLoginPage() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false); 
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState('');
  const navigate = useNavigate();

  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsLoading(true);
    setError(''); 

    try {
      const data = await api.post('/login', { email, password });

      if (data.success) {
        // Pengecekan role Superadmin
        if (data.data.role === 'superadmin') {
          localStorage.setItem('token', data.access_token);
          localStorage.setItem('user', JSON.stringify(data.data));
          navigate('/superadmin/dashboard');
        } else {
           setError('Akses ditolak. Anda bukan Super Admin.');
        }
      } else {
        setError(data.message || 'Login gagal, periksa kembali email dan password Anda.');
      }
    } catch (err: any) {
      setError(err.message || 'Tidak dapat terhubung ke server. Pastikan backend Laravel menyala.');
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="min-h-screen flex  font-sans bg-white">
      
      {/* BAGIAN KIRI: Ilustrasi Gambar */}
      <div className="hidden lg:flex w-1/2 relative bg-[#111111] items-center justify-center overflow-hidden">
        <div 
          className="absolute inset-0 bg-cover bg-center opacity-20 mix-blend-overlay"
          style={{ backgroundImage: "url('https://images.unsplash.com/photo-1550751827-4bd374c3f58b?q=80&w=2000&auto=format&fit=crop')" }}
        ></div>
        <div className="absolute inset-0 bg-gradient-to-br from-[#111111]/95 to-[#111111]/90"></div>

        <div className="relative z-10 p-12 max-w-lg text-white">
          <div className="flex items-center gap-3 mb-8">
            <img 
              src={logoLunara} 
              alt="Logo Lunara Sports" 
              className="h-10 w-auto object-contain brightness-200" 
            />
            <span className="text-3xl font-black tracking-tighter text-white">
              LUNARA<span className="text-[#2FA084]">HQ</span>
            </span>
          </div>
          <h1 className="text-4xl font-extrabold mb-4 leading-tight">
            Pusat Kendali <br/> Sistem Global.
          </h1>
          <p className="text-white/70 text-lg mb-8 leading-relaxed">
            Akses tingkat tertinggi untuk mengelola seluruh data platform, pengguna, dan analitik bisnis Lunara Sports.
          </p>
        </div>
      </div>

      {/* BAGIAN KANAN: Form Login */}
      <div className="w-full lg:w-1/2 flex items-center justify-center p-6 sm:p-12 relative bg-[#FAFAFA]">
        <Link to="/" className="absolute top-6 left-6 lg:left-8 text-sm font-bold text-[#888888] flex items-center gap-2 hover:text-[#2FA084] transition-colors">
          <ArrowLeft className="w-4 h-4" /> Beranda
        </Link>

        <div className="w-full max-w-md animate-fade-in mt-10 lg:mt-0">
          <div className="mb-8 text-center flex flex-col items-center">
            <img 
              src={logoLunara} 
              alt="Logo Lunara Sports" 
              className="h-16 w-auto object-contain mb-4" 
            />
            <h2 className="text-3xl font-extrabold text-[#111111] mb-2">Super Admin</h2>
            <p className="text-[#888888]">Otorisasi sistem tingkat pusat diperlukan.</p>
          </div>

          {error && (
            <div className="mb-6 p-4 bg-red-50 border border-red-200 text-red-600 text-sm font-bold rounded-xl flex items-center justify-center animate-fade-in text-center">
              {error}
            </div>
          )}

          <form className="space-y-5" onSubmit={handleLogin}>
            
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-[#888888] uppercase tracking-wider">Email Akses Root</label>
              <div className="relative">
                <Mail className="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-[#AAAAAA]" />
                <input
                  type="email"
                  required
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  className="w-full pl-12 pr-4 py-3.5 bg-white border border-[#DDDDDD] rounded-xl focus:outline-none focus:border-[#2FA084] focus:ring-2 focus:ring-[#2FA084]/20 text-[#111111] font-medium transition-all shadow-sm"
                  placeholder="sysadmin@lunara.com"
                />
              </div>
            </div>

            <div className="space-y-1.5">
              <div className="flex items-center justify-between">
                <label className="text-xs font-bold text-[#888888] uppercase tracking-wider">Password Kunci</label>
              </div>
              <div className="relative">
                <Lock className="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-[#AAAAAA]" />
                <input
                  type={showPassword ? 'text' : 'password'}
                  required
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  className="w-full pl-12 pr-12 py-3.5 bg-white border border-[#DDDDDD] rounded-xl focus:outline-none focus:border-[#2FA084] focus:ring-2 focus:ring-[#2FA084]/20 text-[#111111] font-medium transition-all shadow-sm"
                  placeholder="••••••••••••"
                />
                <button 
                  type="button" 
                  onClick={() => setShowPassword(!showPassword)}
                  className="absolute right-4 top-1/2 -translate-y-1/2 text-[#AAAAAA] hover:text-[#111111] transition-colors"
                >
                  {showPassword ? <EyeOff className="w-5 h-5" /> : <Eye className="w-5 h-5" />}
                </button>
              </div>
            </div>

            <button
              type="submit"
              disabled={isLoading}
              className="w-full mt-6 flex justify-center items-center gap-2 py-4 border border-transparent rounded-xl shadow-lg text-sm font-bold text-white bg-[#111111] hover:bg-[#2FA084] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#2FA084] transition-all disabled:opacity-70 disabled:cursor-not-allowed transform hover:-translate-y-0.5"
            >
              {isLoading ? <Loader2 className="w-5 h-5 animate-spin" /> : 'Otorisasi Masuk'}
            </button>
            
          </form>
        </div>
      </div>
    </div>
  );
}
