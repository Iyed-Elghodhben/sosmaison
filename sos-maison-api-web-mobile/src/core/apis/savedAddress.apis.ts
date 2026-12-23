import ApiService from '@/core/services/ApiService';

export interface SavedAddress {
  id: number;
  label: string;
  address: string | null;
  lat: number;
  lng: number;
}

export interface SavedAddressPayload {
  label: string;
  address?: string | null;
  lat: number;
  lng: number;
}

export const listSavedAddresses = () => ApiService.get<SavedAddress[]>('/saved-addresses');
export const createSavedAddress = (payload: SavedAddressPayload) => ApiService.post<SavedAddress>('/saved-addresses', payload);
export const updateSavedAddress = (id: number, payload: SavedAddressPayload) => ApiService.put<SavedAddress>(`/saved-addresses/${id}`, payload);
export const deleteSavedAddress = (id: number) => ApiService.delete(`/saved-addresses/${id}`);
