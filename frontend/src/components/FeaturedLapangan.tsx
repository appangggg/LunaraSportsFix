import { useState, useEffect } from 'react';
import { Star, MapPin } from 'lucide-react';
import { api } from '../services/api';

export default function FeaturedLapangan() {
  const [lapangans, setLapangans] = useState<any[]>([]);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    const fetchVenues = async () => {
      try {
        const response = await api.get('/venues');
        if (response.success) {
          // Ambil 3 venue pertama, mapping datanya
          const mapped = response.data.slice(0, 3).map((v: any) => ({
            id: v.id,
            name: v.name,
            kategori: v.kategori || v.courts?.[0]?.type || 'Multisport',
            lokasi: v.lokasi || 'Lokasi',
            rating: v.rating > 0 ? v.rating : 4.8,
            harga: `Rp ${(v.harga_mulai > 0 ? v.harga_mulai : (v.courts?.[0]?.harga || 50000)).toLocaleString('id-ID')}`,
            image: v.image || v.courts?.[0]?.image || 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470&auto=format&fit=crop'
          }));
          setLapangans(mapped);
        }
      } catch (e) {
        console.error('Gagal memuat venue:', e);
      } finally {
        setIsLoading(false);
      }
    };
    fetchVenues();
  }, []);

  return (
    <section className="w-full py-16 md:py-24 bg-[#F8F8F8]">
      <div className="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
        
        {/* Header Section */}
        <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
          <div>
            <h2 className="text-3xl md:text-4xl font-bold text-[#111111] tracking-tight mb-3">
              Rekomendasi Lapangan
            </h2>
            <p className="text-[#888888] text-base">Venue dengan rating tertinggi yang siap kamu gunakan.</p>
          </div>
          <a href="/booking" className="text-[#2FA084] font-semibold hover:text-[#1F6F5F] transition-colors flex items-center gap-1">
            Lihat Semua <span aria-hidden="true">&rarr;</span>
          </a>
        </div>

        {/* Grid Lapangan */}
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
          {isLoading ? (
            <div className="col-span-1 sm:col-span-2 lg:col-span-3 text-center py-12 text-[#888888]">
              Memuat data lapangan...
            </div>
          ) : (
            lapangans.map((item) => (
              <div 
                key={item.id} 
                className="bg-white rounded-2xl overflow-hidden shadow-[0_2px_16px_rgba(0,0,0,0.06)] hover:-translate-y-1 hover:shadow-[0_8px_32px_rgba(47,160,132,0.15)] transition-all duration-300 cursor-pointer group"
              >
                {/* Foto Lapangan */}
                <div className="relative h-[200px] overflow-hidden">
                  <img 
                    src={item.image} 
                    alt={item.name} 
                    className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                  />
                  {/* Badge Kategori */}
                  <div className="absolute top-4 left-4 bg-[#6FCF97]/90 backdrop-blur-sm text-[#1F6F5F] text-xs font-bold px-3 py-1.5 rounded-full uppercase tracking-wider">
                    {item.kategori}
                  </div>
                </div>

                {/* Info Lapangan */}
                <div className="p-6">
                  <h3 className="text-xl font-bold text-[#111111] mb-2">{item.name}</h3>
                  <div className="flex items-center gap-1.5 text-[#888888] text-sm mb-4">
                    <MapPin className="w-4 h-4" />
                    <span>{item.lokasi}</span>
                  </div>
                  
                  <div className="border-t border-[#EEEEEE] pt-4 flex items-center justify-between">
                    <div className="flex items-center gap-1">
                      <Star className="w-5 h-5 text-[#F2C94C] fill-[#F2C94C]" />
                      <span className="font-semibold text-[#111111]">{item.rating}</span>
                    </div>
                    <div className="text-right">
                      <span className="text-xs text-[#888888] block">Mulai dari</span>
                      <span className="text-[#2FA084] font-bold">{item.harga}<span className="text-sm font-normal text-[#888888]">/jam</span></span>
                    </div>
                  </div>
                </div>
              </div>
            ))
          )}
        </div>

      </div>
    </section>
  );
}