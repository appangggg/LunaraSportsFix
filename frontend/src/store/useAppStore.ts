import { create } from 'zustand';
import { api } from '../services/api';

interface AppState {
  user: any | null;
  popularVenues: any[];
  vouchers: any[];
  
  // Loading states
  isUserLoaded: boolean;
  isVenuesLoaded: boolean;
  isVouchersLoaded: boolean;

  // Actions
  fetchUserProfile: (force?: boolean) => Promise<void>;
  fetchPopularVenues: (force?: boolean) => Promise<void>;
  fetchVouchers: (force?: boolean) => Promise<void>;
  fetchAllHomeData: (force?: boolean) => Promise<void>;
}

export const useAppStore = create<AppState>((set, get) => ({
  user: null,
  popularVenues: [],
  vouchers: [],
  
  isUserLoaded: false,
  isVenuesLoaded: false,
  isVouchersLoaded: false,

  fetchUserProfile: async (force = false) => {
    if (get().isUserLoaded && !force) return;
    try {
      const res = await api.get('/user/profile');
      if (res.success) {
        set({ user: res.data, isUserLoaded: true });
        localStorage.setItem('user', JSON.stringify(res.data));
      }
    } catch (err) {
      console.error("Gagal memuat profil terbaru", err);
    }
  },

  fetchPopularVenues: async (force = false) => {
    if (get().isVenuesLoaded && !force) return;
    try {
      const res = await api.get('/venues?limit=3');
      if (res.success) {
        const formattedVenues = res.data.map((item: any) => {
          let minPrice = item.harga_mulai || 0;
          let sports = [item.kategori || 'Olahraga'];
          if (item.courts && item.courts.length > 0) {
            const courtPrices = item.courts.map((c: any) => Number(c.harga)).filter((p: number) => !isNaN(p) && p > 0);
            if (courtPrices.length > 0) minPrice = Math.min(...courtPrices);
            sports = Array.from(new Set(item.courts.map((c: any) => c.type)));
          }

          let fasilitasUtama = [];
          try {
             fasilitasUtama = JSON.parse(item.fasilitas || '[]');
          } catch(e) {}
          if (!Array.isArray(fasilitasUtama)) fasilitasUtama = [];
          if (fasilitasUtama.length === 0) fasilitasUtama = ['Parkir', 'Toilet', 'Kantin'];

          return {
            ...item,
            id: item.id,
            name: item.name,
            category: item.kategori || item.courts?.[0]?.type || 'Olahraga',
            sportsLabel: sports.join(', '),
            lokasi: item.lokasi || 'Lokasi',
            hargaAngka: minPrice,
            price: minPrice.toLocaleString('id-ID'),
            rating_display: item.rating_display || '4.5',
            fasilitasUtama,
            image: item.image || item.courts?.[0]?.image || 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470&auto=format&fit=crop'
          };
        });
        set({ popularVenues: formattedVenues, isVenuesLoaded: true });
      }
    } catch (err) {
      console.error("Gagal memuat lapangan populer", err);
    }
  },

  fetchVouchers: async (force = false) => {
    if (get().isVouchersLoaded && !force) return;
    try {
      const res = await api.get('/vouchers/public');
      if (res.success && res.data.length > 0) {
        set({ vouchers: res.data, isVouchersLoaded: true });
      }
    } catch (err) {
      console.error("Gagal memuat voucher", err);
    }
  },

  fetchAllHomeData: async (force = false) => {
    // Optimization: Bypassing single-threaded server bottleneck by fetching aggregated data in one API call
    if (get().isUserLoaded && get().isVenuesLoaded && get().isVouchersLoaded && !force) return;
    
    try {
      const res = await api.get('/home');
      if (res.success && res.data) {
        
        // Format venues using same logic
        const formattedVenues = (res.data.venues || []).map((item: any) => {
          let minPrice = item.harga_mulai || 0;
          let sports = [item.kategori || 'Olahraga'];
          if (item.courts && item.courts.length > 0) {
            const courtPrices = item.courts.map((c: any) => Number(c.harga)).filter((p: number) => !isNaN(p) && p > 0);
            if (courtPrices.length > 0) minPrice = Math.min(...courtPrices);
            sports = Array.from(new Set(item.courts.map((c: any) => c.type)));
          }

          let fasilitasUtama = [];
          try {
             fasilitasUtama = JSON.parse(item.fasilitas || '[]');
          } catch(e) {}
          if (!Array.isArray(fasilitasUtama)) fasilitasUtama = [];
          if (fasilitasUtama.length === 0) fasilitasUtama = ['Parkir', 'Toilet', 'Kantin'];

          return {
            ...item,
            id: item.id,
            name: item.name,
            category: item.kategori || item.courts?.[0]?.type || 'Olahraga',
            sportsLabel: sports.join(', '),
            lokasi: item.lokasi || 'Lokasi',
            hargaAngka: minPrice,
            price: minPrice.toLocaleString('id-ID'),
            rating_display: item.rating_display || '4.5',
            fasilitasUtama,
            image: item.image || item.courts?.[0]?.image || 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470&auto=format&fit=crop'
          };
        });

        set({ 
          user: res.data.user, isUserLoaded: true,
          popularVenues: formattedVenues, isVenuesLoaded: true,
          vouchers: res.data.vouchers, isVouchersLoaded: true
        });
        
        localStorage.setItem('user', JSON.stringify(res.data.user));
      }
    } catch (err) {
      console.error("Gagal memuat data home terpadu", err);
    }
  }
}));
