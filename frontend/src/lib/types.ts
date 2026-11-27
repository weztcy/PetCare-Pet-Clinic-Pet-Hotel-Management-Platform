export interface User {
  photo?: string;
  id: number;
  name: string;
  email: string;
  phone: string;
  role: "customer" | "provider" | "doctor" | "staff" | "admin" | "super_admin";
  status: string;
  verified_at: string | null;
  address: string;
  preferences?: Record<string, boolean>;
}
export interface Pet {
  id: number;
  owner_id: number;
  name: string;
  species: string;
  breed: string;
  birth_date: string;
  sex: string;
  weight: number;
  image: string;
  allergies: string;
  conditions: string;
  medications: string;
  notes: string;
  archived: number;
  updated_at: string;
}
export interface Provider {
  addons: Resource[];
  id: number;
  name: string;
  type: string;
  city: string;
  address: string;
  phone: string;
  description: string;
  image: string;
  facilities: string[];
  hours: string;
  policy: string;
  status: string;
  auto_confirm: number;
  timezone: string;
  rating: number;
  min_price: number;
  services: Resource[];
  doctors: Resource[];
  kennels: Resource[];
  schedules: Resource[];
  schedule_exceptions: Resource[];
  reviews: Resource[];
  member_role?: string;
}
export interface Resource {
  [key: string]: any;
  id: number;
  name: string;
  price: number;
  active: number;
}
export interface Booking {
  [key: string]: any;
  id: number;
  code: string;
  kind: string;
  status: string;
  start_at: string;
  end_at: string;
  total: number;
  pet_name: string;
  provider_name: string;
  payment_status: string;
  snapshot: {
    name: string;
    quantity: number;
    unit_price: number;
    policy: string;
    timezone: string;
    doctor?: string;
    addons?: Resource[];
  };
  pet: Pet;
  provider: Provider;
  payment: Resource;
}
