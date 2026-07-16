import fs from 'fs';
import path from 'path';

export interface Category {
  id: number;
  name: string;
  icon: string;
}

export interface User {
  id: number;
  full_name: string;
  email: string;
  phone: string;
  region: string;
  district: string;
  role: 'customer' | 'artisan' | 'admin';
  password?: string;
  profile_photo?: string;
  bio?: string;
  trade_category_id?: number;
  years_of_experience?: number;
  is_approved: number; // 0 = pending, 1 = approved, 2 = suspended
  profile_views: number;
  created_at: string;
}

export interface Enquiry {
  id: number;
  customer_id: number;
  artisan_id: number;
  message: string;
  reply?: string;
  status: 'Pending' | 'Replied';
  date_sent: string;
}

export interface Review {
  id: number;
  customer_id: number;
  artisan_id: number;
  rating: number; // 1-5
  text: string;
  date_created: string;
}

export interface SavedArtisan {
  id: number;
  customer_id: number;
  artisan_id: number;
}

export interface GalleryPhoto {
  id: number;
  artisan_id: number;
  photo_url: string;
}

const DB_FILE = path.join(process.cwd(), 'database.json');

const INITIAL_CATEGORIES: Category[] = [
  { id: 1, name: 'Plumber', icon: 'fa-solid fa-faucet' },
  { id: 2, name: 'Electrician', icon: 'fa-solid fa-bolt' },
  { id: 3, name: 'Carpenter', icon: 'fa-solid fa-hammer' },
  { id: 4, name: 'Mason', icon: 'fa-solid fa-trowel' },
  { id: 5, name: 'Tailor', icon: 'fa-solid fa-scissors' },
  { id: 6, name: 'Hairdresser', icon: 'fa-solid fa-scissors' },
  { id: 7, name: 'Painter', icon: 'fa-solid fa-paint-roller' },
  { id: 8, name: 'Welder', icon: 'fa-solid fa-fire' },
  { id: 9, name: 'Mechanic', icon: 'fa-solid fa-wrench' },
  { id: 10, name: 'Fashion Designer', icon: 'fa-solid fa-shirt' }
];

const INITIAL_USERS: User[] = [
  {
    id: 1,
    full_name: 'Emmanuel Mensah',
    email: 'emmanuel@example.com',
    phone: '+233 24 123 4567',
    region: 'Greater Accra',
    district: 'Accra Metropolitan',
    role: 'artisan',
    password: 'password123',
    profile_photo: 'https://picsum.photos/seed/emmanuel/150/150',
    bio: 'Professional plumber with over 8 years of experience in leak detection, bathroom installations, and emergency plumbing across Accra.',
    trade_category_id: 1,
    years_of_experience: 8,
    is_approved: 1,
    profile_views: 124,
    created_at: '2026-01-10T10:00:00Z'
  },
  {
    id: 2,
    full_name: 'Abena Osei',
    email: 'abena@example.com',
    phone: '+233 20 987 6543',
    region: 'Ashanti',
    district: 'Kumasi Metropolitan',
    role: 'artisan',
    password: 'password123',
    profile_photo: 'https://picsum.photos/seed/abena/150/150',
    bio: 'Expert hairdresser and bridal makeup artist specializing in natural hair care, custom wigs, and traditional braiding. Book your session today!',
    trade_category_id: 6,
    years_of_experience: 5,
    is_approved: 1,
    profile_views: 95,
    created_at: '2026-02-15T11:30:00Z'
  },
  {
    id: 3,
    full_name: 'Kofi Boateng',
    email: 'kofi@example.com',
    phone: '+233 54 555 1234',
    region: 'Eastern',
    district: 'New Juaben Municipal (Koforidua)',
    role: 'artisan',
    password: 'password123',
    profile_photo: '',
    bio: 'Certified electrician. Handling home wiring, industrial installations, generator setups, and socket repairs. Quick and highly reliable service.',
    trade_category_id: 2,
    years_of_experience: 12,
    is_approved: 1,
    profile_views: 210,
    created_at: '2026-03-01T09:15:00Z'
  },
  {
    id: 4,
    full_name: 'Kwame Nkrumah',
    email: 'admin@skillsconnect.gov.gh',
    phone: '+233 30 211 2233',
    region: 'Greater Accra',
    district: 'Accra Metropolitan',
    role: 'admin',
    password: 'adminpassword',
    is_approved: 1,
    profile_views: 0,
    created_at: '2026-01-01T08:00:00Z'
  },
  {
    id: 5,
    full_name: 'Ama Koomson',
    email: 'ama@example.com',
    phone: '+233 24 888 9999',
    region: 'Central',
    district: 'Cape Coast Metropolitan',
    role: 'customer',
    password: 'password123',
    is_approved: 1,
    profile_views: 0,
    created_at: '2026-02-20T14:20:00Z'
  },
  {
    id: 6,
    full_name: 'Yaw Owusu',
    email: 'yaw@example.com',
    phone: '+233 26 444 3322',
    region: 'Greater Accra',
    district: 'Tema Metropolitan',
    role: 'artisan',
    password: 'password123',
    profile_photo: 'https://picsum.photos/seed/yaw/150/150',
    bio: 'Experienced carpenter specialized in custom cabinets, modern roofing, and furniture restoration. Clean jobs and durable designs.',
    trade_category_id: 3,
    years_of_experience: 6,
    is_approved: 0, // Pending approval
    profile_views: 12,
    created_at: '2026-07-10T16:45:00Z'
  }
];

const INITIAL_ENQUIRIES: Enquiry[] = [
  {
    id: 1,
    customer_id: 5,
    artisan_id: 1,
    message: 'Hello Emmanuel, I have a leaking pipe under my kitchen sink that needs urgent fixing in East Legon. Are you available this afternoon?',
    reply: 'Hello Ama, yes I am available. I can be there by 3:00 PM. Please send me your specific GPS address.',
    status: 'Replied',
    date_sent: '2026-07-12T13:40:00Z'
  },
  {
    id: 2,
    customer_id: 5,
    artisan_id: 3,
    message: 'Hi Kofi, my living room socket sparked this morning and now there is no power in that section. Can you help?',
    status: 'Pending',
    date_sent: '2026-07-15T08:10:00Z'
  }
];

const INITIAL_REVIEWS: Review[] = [
  {
    id: 1,
    customer_id: 5,
    artisan_id: 1,
    rating: 5,
    text: 'Emmanuel was very professional and punctual. He found the leak in less than 15 minutes and fixed it. His rates were also very reasonable. Highly recommend!',
    date_created: '2026-07-13T09:00:00Z'
  },
  {
    id: 2,
    customer_id: 5,
    artisan_id: 3,
    rating: 4,
    text: 'Great communication and expert wiring service. Recommending him to everyone in Eastern region!',
    date_created: '2026-07-14T15:22:00Z'
  }
];

const INITIAL_SAVED: SavedArtisan[] = [
  { id: 1, customer_id: 5, artisan_id: 1 }
];

const INITIAL_GALLERY: GalleryPhoto[] = [
  { id: 1, artisan_id: 1, photo_url: 'https://picsum.photos/seed/work1/400/300' },
  { id: 2, artisan_id: 1, photo_url: 'https://picsum.photos/seed/work2/400/300' },
  { id: 3, artisan_id: 2, photo_url: 'https://picsum.photos/seed/work3/400/300' }
];

export function getDatabase() {
  if (!fs.existsSync(DB_FILE)) {
    const defaultData = {
      categories: INITIAL_CATEGORIES,
      users: INITIAL_USERS,
      enquiries: INITIAL_ENQUIRIES,
      reviews: INITIAL_REVIEWS,
      saved_artisans: INITIAL_SAVED,
      gallery_photos: INITIAL_GALLERY
    };
    fs.writeFileSync(DB_FILE, JSON.stringify(defaultData, null, 2), 'utf-8');
    return defaultData;
  }
  try {
    const fileContent = fs.readFileSync(DB_FILE, 'utf-8');
    return JSON.parse(fileContent);
  } catch (e) {
    const defaultData = {
      categories: INITIAL_CATEGORIES,
      users: INITIAL_USERS,
      enquiries: INITIAL_ENQUIRIES,
      reviews: INITIAL_REVIEWS,
      saved_artisans: INITIAL_SAVED,
      gallery_photos: INITIAL_GALLERY
    };
    fs.writeFileSync(DB_FILE, JSON.stringify(defaultData, null, 2), 'utf-8');
    return defaultData;
  }
}

export function saveDatabase(data: any) {
  fs.writeFileSync(DB_FILE, JSON.stringify(data, null, 2), 'utf-8');
}
