import axios, { type AxiosInstance, type AxiosRequestConfig } from 'axios';
import JwtService from './JwtService';
import { getSocketId } from './EchoService';

export interface ApiEnvelope<T = any> {
  status: 'success' | 'error';
  message: string;
  data?: T;
  errors?: Record<string, string[]> | [];
}

/**
 * Thin static axios wrapper, simplified from iberis-hr-mobile's ApiService:
 * no payload encryption, no request de-duplication, single JWT guard
 * (artisan/particulier share one token, role lives on the user object).
 */
class ApiService {
  public static instance: AxiosInstance;

  public static init(): void {
    ApiService.instance = axios.create({
      baseURL: import.meta.env.VITE_APP_API_URL ?? 'http://127.0.0.1:8787/api/v1',
      headers: { Accept: 'application/json' },
    });

    ApiService.instance.interceptors.request.use((config) => {
      const token = JwtService.getToken();
      if (token) {
        config.headers.Authorization = `Bearer ${token}`;
      }
      const socketId = getSocketId();
      if (socketId) {
        config.headers['X-Socket-ID'] = socketId;
      }
      return config;
    });

    ApiService.instance.interceptors.response.use(
      (response) => response,
      async (error) => {
        if (error?.response?.status === 401) {
          await JwtService.destroyToken();
        }
        return Promise.reject(error);
      }
    );
  }

  public static get<T = any>(url: string, params: AxiosRequestConfig['params'] = {}) {
    return ApiService.instance.get<ApiEnvelope<T>>(url, { params });
  }

  public static post<T = any>(url: string, payload: any = {}) {
    return ApiService.instance.post<ApiEnvelope<T>>(url, payload);
  }

  public static put<T = any>(url: string, payload: any = {}) {
    return ApiService.instance.put<ApiEnvelope<T>>(url, payload);
  }

  public static delete<T = any>(url: string) {
    return ApiService.instance.delete<ApiEnvelope<T>>(url);
  }
}

export default ApiService;
