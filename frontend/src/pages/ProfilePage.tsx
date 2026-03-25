import { useState, useEffect } from 'react';
import { User, Mail, ShieldCheck, CreditCard, History, Edit3, Ticket, MapPin, Crown, Gift, Activity, Flame, Trophy, X, Share2, Lock, Phone, CheckCircle2, ScanLine, Target } from 'lucide-react';
import { Link } from 'react-router-dom';
import { api } from '../services/api';

const getSportIcon = (sport: string) => {
  return <Trophy className="w-4 h-4" />;
};

export default function ProfilePage() {
  const [selectedTicketForQR, setSelectedTicketForQR] = useState<any>(null);
  const [user, setUser] = useState<any>(null);
  const [showToast, setShowToast] = useState(false);
  const [toastMessage, setToastMessage] = useState('');
  const [showRewardModal, setShowRewardModal] = useState(false);
  // [TUGAS 3] State untuk proses sync status pembayaran
  const [syncingId, setSyncingId] = useState<number | null>(null);
  const [historyList, setHistoryList] = useState<any[]>([]);

  const handleShareProfile = () => {
    const url = window.location.origin + '/profile/' + user?.id;
    if (navigator.share) {
      navigator.share({
        title: 'Profil Lunara Sports - ' + user?.name,
        url: url
      }).catch(console.error);
    } else {
      navigator.clipboard.writeText(url);
      setToastMessage('Link Profil disalin ke clipboard!');
      setShowToast(true);
      setTimeout(() => setShowToast(false), 3000);
    }
  };

  useEffect(() => {
    const fetchProfile = async () => {
      try {
        const res = await api.get('/user/profile');
        if (res.success) {
          setUser(res.data);
          localStorage.setItem('user', JSON.stringify(res.data)); // Keep localstorage synced
        }
      } catch (err) {
        console.error('Failed to fetch profile', err);
        // Fallback to localstorage if offline
        const storedUser = localStorage.getItem('user');
        if (storedUser && storedUser !== 'undefined') {
          try {
            setUser(JSON.parse(storedUser));
          } catch (e) {
            console.error('Failed to parse user from local storage', e);
            setUser(null);
          }
        }
      }
    };
    fetchProfile();




    api.get('/history').then(res => {
      if (res.success && Array.isArray(res.data)) {
        setHistoryList(res.data.slice(0, 3));
      }
    }).catch(console.error);
  }, []);

  // [TUGAS 3] Fungsi sync status pembayaran
  const handleSyncPayment = async (bookingId: number) => {
    setSyncingId(bookingId);
    try {
      const res = await api.post(`/bookings/${bookingId}/sync-status`, {});
      if (res.success && res.updated) {
        setToastMessage('✅ Pembayaran dikonfirmasi! Status diperbarui.');
        setShowToast(true);
        setTimeout(() => setShowToast(false), 4000);
        // Refresh data profil agar status berubah di UI
        const refreshed = await api.get('/user/profile');
        if (refreshed.success) {
          setUser(refreshed.data);
          localStorage.setItem('user', JSON.stringify(refreshed.data));
        }
      } else if (res.success && res.already_paid) {
        setToastMessage('Pembayaran sudah dikonfirmasi sebelumnya.');
        setShowToast(true);
        setTimeout(() => setShowToast(false), 3000);
      } else {
        setToastMessage('Status: ' + (res.message || 'Pembayaran belum dikonfirmasi.'));
        setShowToast(true);
        setTimeout(() => setShowToast(false), 4000);
      }
    } catch (err: any) {
      setToastMessage('Gagal cek status: ' + (err.message || 'Coba lagi.'));
      setShowToast(true);
      setTimeout(() => setShowToast(false), 4000);
    } finally {
      setSyncingId(null);
    }
  };

  if (!user) {
    return (
      <div className="min-h-screen bg-[#F8F8F8] flex items-center justify-center pt-20">
        <p className="text-[#888888] animate-pulse">Memuat data profil...</p>
      </div>
    );
  }

 return (
    <div className="min-h-screen bg-[#F8F8F8] pt-28 pb-20 font-sans">
      {/* Ubah max-w-[800px] menjadi max-w-[1100px] agar lebih lega di desktop */}
      <div className="max-w-[1100px] mx-auto px-4 sm:px-6 lg:px-8">
        
        <h1 className="text-2xl sm:text-3xl font-extrabold text-[#111111] tracking-tight mb-8">
          Profil <span className="text-[#2FA084]">Pengguna</span>
        </h1>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          
         {/* ========================================= */}
          {/* KARTU KIRI: Avatar & Gamifikasi */}
          {/* ========================================= */}
          <div className="md:col-span-1 flex flex-col gap-6">
            
            {/* 1. Kartu Profil Dasar (Yang Sudah Ada) */}
            <div className="bg-white rounded-2xl p-6 border border-[#EEEEEE] shadow-sm flex flex-col items-center text-center relative overflow-hidden">
              <div className="absolute top-0 left-0 w-full h-24 bg-gradient-to-b from-[#2FA084]/20 to-transparent"></div>
              
              <img 
                src={user.avatar ? `${import.meta.env.VITE_API_BASE_URL.replace('/api', '')}/storage/${user.avatar}` : `https://ui-avatars.com/api/?name=${encodeURIComponent(user.name)}&background=2FA084&color=fff&size=128&rounded=true&bold=true`} 
                alt="Avatar" 
                className="w-24 h-24 rounded-full border-4 border-white shadow-md relative z-10 mb-4 object-cover"
              />
              
              <h2 className="text-lg font-bold text-[#111111]">{user.name}</h2>
              <p className="text-sm text-[#888888] mb-4 uppercase">{user.role || 'Member'}</p>

              <span className="flex items-center gap-1.5 px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold mb-6">
                <ShieldCheck className="w-4 h-4" /> Akun Terverifikasi
              </span>

              <Link to="/settings" className="w-full flex justify-center items-center gap-2 py-2.5 px-4 rounded-xl border border-[#EEEEEE] text-sm font-bold text-[#111111] hover:bg-[#F8F8F8] transition-colors">
                <Edit3 className="w-4 h-4" /> Pengaturan Akun
              </Link>
            </div>

            {/* 2. Kartu Membership & Loyalty (BARU!) */}
            <div className="bg-white rounded-2xl p-5 border border-[#EEEEEE] shadow-sm relative overflow-hidden group">
              {/* Ornamen kilauan gold */}
              <div className="absolute -right-6 -top-6 w-24 h-24 bg-yellow-400/10 rounded-full blur-2xl group-hover:bg-yellow-400/20 transition-all"></div>

              <div className="flex justify-between items-start mb-1 relative z-10">
                <div>
                  <h3 className="text-2xl font-black text-[#111111] tracking-tight">GOLD</h3>
                  <p className="text-xs font-bold text-[#888888] uppercase tracking-wider">Tier Status</p>
                </div>
                <div className="p-2 bg-gradient-to-br from-yellow-100 to-yellow-200 text-yellow-700 rounded-xl shadow-sm border border-yellow-300/50">
                  <Crown className="w-5 h-5" />
                </div>
              </div>

              <p className="text-[10px] text-[#888888] mb-5 font-medium relative z-10">Member since 2026</p>

              {/* Progress Bar Points */}
              <div className="space-y-2 mb-5 relative z-10">
                <div className="flex justify-between text-xs font-bold">
                  <span className="text-[#2FA084] flex items-center gap-1">
                    <span className="w-1.5 h-1.5 rounded-full bg-[#2FA084]"></span> {user?.points || 0} pts
                  </span>
                  <span className="text-[#888888]">3,000 pts</span>
                </div>
                
                {/* Track Bar */}
                <div className="w-full bg-[#F8F8F8] rounded-full h-2.5 overflow-hidden border border-[#EEEEEE]">
                  {/* Fill Bar (Width menunjukkan progress) */}
                  <div className="bg-gradient-to-r from-[#2FA084] to-[#6FCF97] h-full rounded-full" style={{ width: `${Math.min(((user?.points || 0) / 3000) * 100, 100)}%` }}></div>
                </div>
                
                <p className="text-[10px] text-[#888888] text-right">{Math.max(3000 - (user?.points || 0), 0)} pts menuju <span className="font-bold text-[#111111]">Platinum</span></p>
              </div>

              <button type="button" 
                onClick={() => setShowRewardModal(true)}
                className="w-full flex justify-center items-center gap-2 py-2.5 px-4 rounded-xl bg-[#111111] text-white text-sm font-bold hover:bg-[#2FA084] transition-colors relative z-10 shadow-md"
              >
                <Gift className="w-4 h-4" />
                Redeem Reward
              </button>
            </div>
            {/* 3. Kartu Bio & Social Share (BARU) */}
            <div className="bg-white rounded-2xl p-5 border border-[#EEEEEE] shadow-sm">
              <h3 className="text-xs font-extrabold text-[#888888] mb-3 tracking-wider uppercase">Tentang Saya</h3>
              <p className="text-sm text-[#111111] italic mb-4">
                "Penggemar Olahraga sejati. Let's play!"
              </p>
              <div className="flex gap-2">
                <span className="px-2.5 py-1 bg-[#F8F8F8] text-[#888888] rounded-md text-[10px] font-bold border border-[#EEEEEE]">#LunaraSports</span>
              </div>
              <button type="button" 
                onClick={handleShareProfile}
                className="w-full mt-4 flex justify-center items-center gap-2 py-2 px-4 rounded-xl border border-[#EEEEEE] text-xs font-bold text-[#111111] hover:bg-[#2FA084] hover:text-white hover:border-[#2FA084] transition-colors shadow-sm"
              >
                <Share2 className="w-3.5 h-3.5" /> Bagikan Profil
              </button>
            </div>

            {/* 4. Kartu Pencapaian & Favorit (BARU) */}
            <div className="bg-white rounded-2xl p-5 border border-[#EEEEEE] shadow-sm">
              <h3 className="text-xs font-extrabold text-[#888888] mb-4 tracking-wider uppercase">Favorit & Lencana</h3>
              
              {/* Tag Olahraga Favorit */}
              <div className="flex flex-wrap gap-2 mb-5">
                {user?.favorite_sports?.map((sport: string, idx: number) => {
                  const colors = [
                    'bg-blue-50 text-blue-600 border-blue-100',
                    'bg-orange-50 text-orange-600 border-orange-100',
                    'bg-green-50 text-green-600 border-green-100'
                  ];
                  const color = colors[idx % colors.length];
                  return (
                    <div key={idx} className={`flex items-center gap-1.5 px-3 py-1.5 ${color} rounded-lg text-xs font-bold border`}>
                      {getSportIcon(sport)} {sport}
                    </div>
                  );
                })}
              </div>

              <div className="w-full h-px bg-[#EEEEEE] mb-5"></div>

              {/* Sistem Badge/Achievement */}
              <div className="grid grid-cols-3 gap-2">
                {user?.badges?.map((badge: any, idx: number) => {
                  if (badge.locked) {
                    return (
                      <div key={idx} className="flex flex-col items-center text-center group cursor-not-allowed">
                        <div className="w-12 h-12 rounded-full bg-[#F8F8F8] border-2 border-dashed border-[#CCCCCC] flex items-center justify-center text-[#CCCCCC] mb-1.5 group-hover:bg-[#EEEEEE] transition-colors">
                          <Lock className="w-4 h-4" />
                        </div>
                        <span className="text-[9px] font-bold text-[#888888] leading-tight" dangerouslySetInnerHTML={{ __html: badge.name.replace(' ', '<br/>') }}></span>
                      </div>
                    );
                  }

                  let bgClass = '';
                  if (badge.color === 'blue') bgClass = 'from-blue-300 to-indigo-500';
                  else if (badge.color === 'orange') bgClass = 'from-amber-300 to-orange-500';
                  else if (badge.color === 'gold') bgClass = 'from-yellow-300 to-yellow-600';
                  
                  const Icon = badge.icon === 'Activity' ? Activity : badge.icon === 'Flame' ? Flame : Trophy;

                  return (
                    <div key={idx} className="flex flex-col items-center text-center group cursor-help">
                      <div className={`w-12 h-12 rounded-full bg-gradient-to-br ${bgClass} flex items-center justify-center text-white shadow-md mb-1.5 group-hover:scale-110 transition-transform`}>
                        <Icon className="w-6 h-6" />
                      </div>
                      <span className="text-[9px] font-bold text-[#111111] leading-tight" dangerouslySetInnerHTML={{ __html: badge.name.replace(' ', '<br/>') }}></span>
                    </div>
                  );
                })}
              </div>
            </div>
          </div>
          

          {/* KARTU KANAN: Detail Informasi */}
          <div className="md:col-span-2 space-y-6">
            {/* ========================================= */}
            {/* TIKET AKTIF (UPCOMING ACTIVITY) */}
            {/* ========================================= */}
            <div className="bg-gradient-to-br from-[#2FA084] to-[#111111] rounded-2xl p-6 shadow-md text-white relative overflow-hidden">
              {/* Ornamen Cahaya Background */}
              <div className="absolute -right-8 -top-8 w-40 h-40 bg-[#6FCF97]/20 rounded-full blur-3xl"></div>
              
              <div className="flex items-center justify-between mb-5 relative z-10">
                <div className="flex items-center gap-3">
                  <div className="p-2.5 bg-white/10 rounded-xl backdrop-blur-md border border-white/10">
                    <Ticket className="w-5 h-5 text-[#6FCF97]" />
                  </div>
                  <h3 className="font-bold tracking-wide text-sm uppercase text-[#CCCCCC]">Jadwal Terdekat</h3>
                </div>
                {user?.active_tickets?.length > 0 && (
                  <span className={`text-xs font-bold px-3 py-1 rounded-full ${
                    user.active_tickets[0].status === 'pending' ? 'bg-orange-400 text-white animate-pulse' : 
                    user.active_tickets[0].status === 'completed' ? 'bg-blue-100 text-blue-600' : 'bg-[#6FCF97] text-[#111111] animate-pulse'
                  }`}>
                    {user.active_tickets[0].status === 'pending' ? 'Menunggu Pembayaran' : 
                     user.active_tickets[0].status === 'completed' ? 'Selesai / Terpakai' : 'Aktif'}
                  </span>
                )}
              </div>

              {user?.active_tickets?.length > 0 ? (
                <>
                  <div className="space-y-4 relative z-10 mb-6">
                    <div>
                      <h4 className="font-extrabold text-xl sm:text-2xl mb-1">{user.active_tickets[0].court?.venue?.name || 'Gelora Futsal Arena'} - Lap. {user.active_tickets[0].court?.name || 'A'}</h4>
                      <p className="text-[#CCCCCC] text-sm flex items-center gap-1.5">
                        <MapPin className="w-3.5 h-3.5" /> {user.active_tickets[0].court?.venue?.lokasi || 'Jl. Sultan Hasanuddin, Gowa'}
                      </p>
                    </div>
                    
                    <div className="flex flex-wrap gap-x-8 gap-y-3 bg-white/5 p-4 rounded-xl border border-white/10">
                      <div>
                        <p className="text-white/50 text-[10px] font-bold uppercase tracking-wider mb-0.5">Tanggal</p>
                        <p className="font-semibold text-sm">{user.active_tickets[0].booking_date}</p>
                      </div>
                      <div>
                        <p className="text-white/50 text-[10px] font-bold uppercase tracking-wider mb-0.5">Waktu</p>
                        <p className="font-semibold text-sm">
                          {(typeof user.active_tickets[0].time_slots === 'string' ? JSON.parse(user.active_tickets[0].time_slots) : user.active_tickets[0].time_slots).join(', ')} WITA
                        </p>
                      </div>
                      <div>
                        <p className="text-white/50 text-[10px] font-bold uppercase tracking-wider mb-0.5">Kode Booking</p>
                        <p className="font-mono font-bold text-[#6FCF97] text-sm">LNR-{user.active_tickets[0].id}</p>
                      </div>
                    </div>
                    {(user.active_tickets[0].status === 'paid' || user.active_tickets[0].status === 'settlement') && (
                    <button type="button" 
                      onClick={() => setSelectedTicketForQR(user.active_tickets[0])}
                      className="w-full flex items-center justify-center gap-2 bg-[#2FA084] text-white py-3.5 rounded-xl font-bold hover:bg-[#1F6F5F] transition-all shadow-lg hover:shadow-[#2FA084]/20 hover:-translate-y-1 mt-2"
                    >
                      <ScanLine className="w-5 h-5" /> Lihat Tiket QR
                    </button>
                    )}{/* [TUGAS 3] Tombol Cek Status jika masih pending */}
                  {user.active_tickets[0].status === 'pending' && (
                    <div className="flex flex-col sm:flex-row gap-2 mt-3 w-full">
                      <button type="button"
                        onClick={() => handleSyncPayment(user.active_tickets[0].id)}
                        disabled={syncingId === user.active_tickets[0].id}
                        className="flex-1 flex items-center justify-center gap-2 bg-white/10 border border-white/20 text-white font-bold py-3 rounded-xl hover:bg-white/20 transition-all relative z-10 disabled:opacity-60 text-sm"
                      >
                        {syncingId === user.active_tickets[0].id ? (
                          <>
                            <svg className="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                              <path d="M21 12a9 9 0 1 1-6.219-8.56" />
                            </svg>
                            Memeriksa...
                          </>
                        ) : (
                          <> 🔄 Cek Midtrans </>
                        )}
                      </button>

                      {/* Tombol Force Paid khusus Dev / Localhost untuk Testing */}
                      <button type="button"
                        onClick={async () => {
                          try {
                            const res = await api.get(`/dev/force-paid/${user.active_tickets[0].id}`);
                            if (res.success) {
                              setToastMessage(res.message);
                              setShowToast(true);
                              setTimeout(() => setShowToast(false), 3000);
                              const refreshed = await api.get('/user/profile');
                              if (refreshed.success) {
                                setUser(refreshed.data);
                                localStorage.setItem('user', JSON.stringify(refreshed.data));
                              }
                            }
                          } catch (e) {
                            console.error(e);
                          }
                        }}
                        className="flex-1 flex items-center justify-center gap-2 bg-yellow-500/20 border border-yellow-500/50 text-yellow-300 font-bold py-3 rounded-xl hover:bg-yellow-500/30 transition-all relative z-10 text-sm"
                        title="Simulasi Webhook (Dev Only)"
                      >
                        ⚡ Force Paid (Dev)
                      </button>
                    </div>
                  )}
                  </div>
                </>
              ) : (
                <div className="relative z-10 text-center py-6">
                  <p className="text-[#CCCCCC] text-sm mb-4">Belum ada jadwal olahraga terdekat.</p>
                  <Link to="/booking" className="inline-block bg-[#6FCF97] text-[#111111] font-bold py-2 px-6 rounded-xl hover:bg-[#2FA084] hover:text-white transition-all">
                    Yuk Booking Lapangan!
                  </Link>
                </div>
              )}
            </div>
            {/* ========================================= */}
            {/* STATISTIK OLAHRAGA (SPORTS ANALYTICS) */}
            {/* ========================================= */}
            <div className="grid grid-cols-3 gap-3 sm:gap-4 mb-6">
              
              {/* Stat 1: Total Match */}
              <div className="bg-white rounded-2xl p-4 sm:p-5 border border-[#EEEEEE] shadow-sm flex flex-col items-center justify-center text-center group hover:border-[#2FA084] transition-colors">
                <div className="w-10 h-10 rounded-full bg-[#F8F8F8] text-[#111111] flex items-center justify-center mb-3 group-hover:bg-[#2FA084] group-hover:text-white transition-colors">
                  <Trophy className="w-5 h-5" />
                </div>
                <h4 className="text-xl sm:text-2xl font-black text-[#111111]">{user?.total_matches || 0}</h4>
                <p className="text-[10px] sm:text-xs font-bold text-[#888888] uppercase tracking-wider mt-0.5">Matches</p>
              </div>

              {/* Stat 2: Total Hours */}
              <div className="bg-white rounded-2xl p-4 sm:p-5 border border-[#EEEEEE] shadow-sm flex flex-col items-center justify-center text-center group hover:border-[#2FA084] transition-colors">
                <div className="w-10 h-10 rounded-full bg-[#F8F8F8] text-[#111111] flex items-center justify-center mb-3 group-hover:bg-[#2FA084] group-hover:text-white transition-colors">
                  <Activity className="w-5 h-5" />
                </div>
                <h4 className="text-xl sm:text-2xl font-black text-[#111111]">{user?.total_hours_played || 0}<span className="text-sm font-bold text-[#888888] ml-0.5">h</span></h4>
                <p className="text-[10px] sm:text-xs font-bold text-[#888888] uppercase tracking-wider mt-0.5">Played</p>
              </div>

              {/* Stat 3: Calories */}
              <div className="bg-white rounded-2xl p-4 sm:p-5 border border-[#EEEEEE] shadow-sm flex flex-col items-center justify-center text-center group hover:border-[#2FA084] transition-colors">
                <div className="w-10 h-10 rounded-full bg-red-50 text-red-500 flex items-center justify-center mb-3 group-hover:bg-red-500 group-hover:text-white transition-colors">
                  <Flame className="w-5 h-5" />
                </div>
                <h4 className="text-xl sm:text-2xl font-black text-[#111111]">{user?.total_calories ? (user.total_calories / 1000).toFixed(1) : '0'} <span className="text-sm font-bold text-[#888888] ml-0.5">k</span></h4>
                <p className="text-[10px] sm:text-xs font-bold text-[#888888] uppercase tracking-wider mt-0.5">Kcal Burned</p>
              </div>

            </div>
            {/* Info Pribadi */}
            <div className="bg-white rounded-2xl p-6 border border-[#EEEEEE] shadow-sm">
              <h3 className="text-sm font-extrabold text-[#888888] mb-5 tracking-wider">INFORMASI PRIBADI</h3>
              
              <div className="space-y-5">
                <div className="flex items-center gap-4">
                  <div className="p-2.5 bg-[#F8F8F8] rounded-xl"><User className="w-5 h-5 text-[#2FA084]" /></div>
                  <div>
                    <p className="text-xs text-[#888888] mb-0.5">Nama Lengkap</p>
                    <p className="font-bold text-[#111111]">{user.name}</p>
                  </div>
                </div>

                <div className="w-full h-px bg-[#EEEEEE]"></div>

                <div className="flex items-center gap-4">
                  <div className="p-2.5 bg-[#F8F8F8] rounded-xl"><Mail className="w-5 h-5 text-[#2FA084]" /></div>
                  <div>
                    <p className="text-xs text-[#888888] mb-0.5">Alamat Email</p>
                    <p className="font-bold text-[#111111]">{user.email}</p>
                  </div>
                </div>

                <div className="w-full h-px bg-[#EEEEEE]"></div>

                <div className="flex items-center gap-4">
                  <div className="p-2.5 bg-[#F8F8F8] rounded-xl"><Phone className="w-5 h-5 text-[#2FA084]" /></div>
                  <div>
                    <p className="text-xs text-[#888888] mb-0.5">Nomor Handphone (WhatsApp)</p>
                    <p className="font-bold text-[#111111]">
                      {user.customer_phone || '-'}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            {/* Menu Navigasi Cepat */}
            <div className="grid grid-cols-1 gap-4">
              <Link to="/history" className="bg-white p-5 rounded-2xl border border-[#EEEEEE] shadow-sm hover:shadow-md transition-all group flex items-center gap-4">
                <div className="w-12 h-12 bg-[#F8F8F8] group-hover:bg-[#2FA084] group-hover:text-white rounded-full flex items-center justify-center text-[#111111] transition-colors">
                  <History className="w-6 h-6" />
                </div>
                <div>
                  <h4 className="font-bold text-[#111111] text-lg">Riwayat Pesanan</h4>
                  <p className="text-sm text-[#888888] mt-0.5">Cek status belanjamu</p>
                </div>
              </Link>
            </div>

            {/* ========================================= */}
            {/* TIMELINE AKTIVITAS (ACTIVITY HISTORY) */}
            {/* ========================================= */}
            <div className="bg-white rounded-2xl p-6 border border-[#EEEEEE] shadow-sm">
              <h3 className="text-sm font-extrabold text-[#888888] mb-6 tracking-wider uppercase">Riwayat Aktivitas</h3>
              
              <div className="relative border-l-2 border-[#EEEEEE] ml-3 space-y-6">
                
                {historyList.length > 0 ? (
                  historyList.map((hist, idx) => (
                    <div key={idx} className="relative pl-6">
                      <div className={`absolute -left-[9px] top-0 w-4 h-4 rounded-full ${idx === 0 ? 'bg-[#2FA084]' : 'bg-[#CCCCCC]'} border-4 border-white shadow-sm`}></div>
                      <h4 className="font-bold text-[#111111] text-sm">
                        Booking {hist.court?.venue?.name || 'Venue'} - {hist.court?.name || 'Lapangan'}
                      </h4>
                      <p className="text-xs text-[#888888] mt-0.5">
                        {hist.booking_date} • {hist.status === 'paid' ? 'Selesai' : hist.status}
                      </p>
                    </div>
                  ))
                ) : (
                  <p className="text-sm text-[#888888] pl-6">Belum ada riwayat aktivitas.</p>
                )}

              </div>
              
              <Link to="/history" className="w-full mt-6 py-2.5 rounded-xl bg-[#F8F8F8] text-[#111111] text-xs font-bold hover:bg-[#EEEEEE] transition-colors flex items-center justify-center">
                Lihat Semua Aktivitas
              </Link>
            </div>
          </div>
        </div>

      </div>
      {/* ========================================= */}
      {/* MODAL POP-UP QR TIKET */}
      {/* ========================================= */}
      {selectedTicketForQR && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
          <div className="bg-white rounded-3xl w-full max-w-sm overflow-hidden shadow-2xl relative transform transition-all animate-fade-in">
            
            {/* Header Modal */}
            <div className="bg-gradient-to-r from-[#2FA084] to-[#1F6F5F] p-5 text-center relative">
              <button type="button" 
                onClick={() => setSelectedTicketForQR(null)} 
                className="absolute top-4 right-4 text-white/70 hover:text-white transition-colors"
              >
                <X className="w-6 h-6" />
              </button>
              <h3 className="text-white font-bold text-lg">Tiket Masuk</h3>
              <p className="text-white/80 text-xs mt-0.5">Tunjukkan layar ini ke petugas venue</p>
            </div>
            
            {/* Body Modal (Isi QR Code) */}
            <div className="p-8 flex flex-col items-center">
              <div className="p-4 bg-white border-2 border-dashed border-[#2FA084]/30 rounded-2xl mb-5 shadow-sm">
                {/* Menggunakan API publik untuk men-generate QR Code asli */}
                <img 
                  src={`https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=LNR-${selectedTicketForQR.id}-LUNARASPORTS`} 
                  alt="QR Code Ticket" 
                  className="w-48 h-48" 
                />
              </div>
              <h4 className="font-mono font-bold text-2xl tracking-widest text-[#111111] mb-1">LNR-{selectedTicketForQR.id}</h4>
              <p className="text-[#888888] text-sm font-medium">{selectedTicketForQR.court?.name || 'Lapangan'} - {selectedTicketForQR.booking_date}</p>
              <p className="text-[#2FA084] text-xs font-bold mt-2 bg-[#2FA084]/10 px-3 py-1 rounded-full">Valid & Sudah Dibayar</p>
            </div>
            
          </div>
        </div>
      )}

      {/* MODAL REDEEM REWARD */}
      {showRewardModal && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm animate-fade-in">
          <div className="bg-white rounded-3xl w-full max-w-sm p-6 text-center shadow-2xl relative">
            <button type="button" 
              onClick={() => setShowRewardModal(false)} 
              className="absolute top-4 right-4 text-[#888888] hover:text-[#111111] transition-colors"
            >
              <X className="w-5 h-5" />
            </button>
            <div className="w-16 h-16 bg-yellow-100 text-yellow-600 rounded-full flex items-center justify-center mx-auto mb-4 mt-2">
              <Gift className="w-8 h-8" />
            </div>
            <h3 className="font-extrabold text-[#111111] text-xl mb-1">Tukar Poin Reward</h3>
            <p className="text-sm text-[#888888] mb-6">Saldo poin kamu saat ini: <span className="font-bold text-[#2FA084]">{user?.points || 0} pts</span></p>
            
            <button type="button" 
              onClick={async () => {
                if ((user?.points || 0) < 1000) {
                  setToastMessage('Poin belum cukup untuk ditukar!');
                  setShowToast(true);
                  setTimeout(() => setShowToast(false), 3000);
                  setShowRewardModal(false);
                  return;
                }
                try {
                  const res = await api.post('/vouchers/redeem', {});
                  if (res.success) {
                    setToastMessage(res.message);
                    setShowToast(true);
                    setTimeout(() => setShowToast(false), 5000);
                    setShowRewardModal(false);
                    // Refresh user profile
                    const refreshed = await api.get('/user/profile');
                    if (refreshed.success) {
                      setUser(refreshed.data);
                      localStorage.setItem('user', JSON.stringify(refreshed.data));
                    }
                  } else {
                    setToastMessage(res.message || 'Gagal redeem poin');
                    setShowToast(true);
                    setTimeout(() => setShowToast(false), 3000);
                  }
                } catch (err: any) {
                  setToastMessage(err.message || 'Gagal redeem poin');
                  setShowToast(true);
                  setTimeout(() => setShowToast(false), 3000);
                }
              }}
              className="w-full py-3 bg-[#111111] text-white font-bold rounded-xl hover:bg-[#2FA084] transition-colors"
            >
              Tukar Voucher Diskon (1000 pts)
            </button>
          </div>
        </div>
      )}

      {/* TOAST NOTIFICATION */}
      {showToast && (
        <div className="fixed bottom-6 right-6 z-50 animate-fade-in">
          
      <div className="bg-[#111111] text-white shadow-xl rounded-xl p-4 flex items-center gap-3">
            <CheckCircle2 className="w-5 h-5 text-[#2FA084]" />
            <p className="text-sm font-bold tracking-wide">{toastMessage}</p>
          </div>
        </div>
      )}

    </div>
  );
  
}